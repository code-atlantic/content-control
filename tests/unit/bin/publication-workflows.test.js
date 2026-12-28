const fs = require( 'node:fs' );
const vm = require( 'node:vm' );
const yaml = require( 'js-yaml' );

function workflow( name ) {
	return yaml.load(
		fs.readFileSync( `.github/workflows/${ name }.yml`, 'utf8' )
	);
}

const release = workflow( 'release' );
const metadata = workflow( 'deploy-readme-assets' );
const target = workflow( 'pr-target-check' );

// Exercise the actual github-script steps without credentials or network access.
function fixture( branch = 'release/2.7.5' ) {
	const pull = {
		number: 42,
		merged_at: '2026-12-20T12:00:00Z',
		merged: true,
		merge_commit_sha: 'merged',
		merged_by: { login: 'maintainer' },
		base: { ref: 'master' },
		head: { ref: branch, repo: { full_name: 'owner/plugin' } },
		user: { login: 'maintainer' },
	};
	const context = {
		eventName: 'push',
		sha: 'merged',
		payload: { before: 'previous', pull_request: pull },
		repo: { owner: 'owner', repo: 'plugin' },
	};
	const results = {
		commits: [ pull ],
		reviews: [],
		files: [ { filename: 'readme.txt' } ],
	};
	const rest = {
		repos: {
			listPullRequestsAssociatedWithCommit: 'commits',
			getCollaboratorPermissionLevel: () => ( {
				data: { permission: 'write' },
			} ),
			getBranch: () => ( { data: { commit: { sha: 'merged' } } } ),
			getContent: () => ( {
				data: {
					content: Buffer.from( '{"version":"2.7.5"}' ).toString(
						'base64'
					),
				},
			} ),
			getCommit: () => ( { data: { parents: [ { sha: 'parent' } ] } } ),
		},
		pulls: {
			get: () => ( { data: pull } ),
			listReviews: 'reviews',
			listFiles: 'files',
		},
		git: {
			getRef: () => {
				throw Object.assign( new Error(), { status: 404 } );
			},
		},
	};
	async function run( job, env = {} ) {
		const outputs = {};
		const { script } = job.steps.find( ( step ) => step.with?.script ).with;
		const result = await vm.runInNewContext(
			`(async () => { ${ script } })()`,
			{
				context,
				Buffer,
				process: { env },
				setTimeout: ( resolve ) => resolve(),
				github: { rest, paginate: ( key ) => results[ key ] },
				core: {
					setOutput: ( key, value ) => ( outputs[ key ] = value ),
					setFailed: ( message ) => {
						throw new Error( message );
					},
					info: () => {},
				},
			}
		);
		return result ?? outputs;
	}
	return { run, pull, context, rest, results };
}

describe( 'publication workflows', () => {
	it.each( [
		[ 'plugin-check', 'plugin-check' ],
		[ 'publication-gate', 'publication-gate' ],
		[ 'release', 'build' ],
	] )( 'uses the frozen pnpm workspace in %s', ( name, job ) => {
		const { steps } = workflow( name ).jobs[ job ];
		const setup = steps.findIndex( ( step ) =>
			step.uses?.startsWith( 'pnpm/action-setup@' )
		);
		const cache = steps.findIndex(
			( step ) => step.with?.cache === 'pnpm'
		);
		const install = steps.findIndex(
			( step ) => step.run === 'pnpm install --frozen-lockfile'
		);
		const build = steps.findIndex( ( step ) =>
			step.run?.includes( 'pnpm run release:build' )
		);

		expect( setup ).toBeGreaterThanOrEqual( 0 );
		expect( cache ).toBeGreaterThan( setup );
		expect( install ).toBeGreaterThan( cache );
		expect( build ).toBeGreaterThan( install );
	} );

	it( 'uses a single master push trigger and keeps both retry paths', () => {
		expect( release.on.push.branches ).toEqual( [ 'master' ] );
		expect( release.on.workflow_dispatch ).toBeDefined();
		expect( release.on.repository_dispatch.types ).toContain(
			'retry_approved_readme_assets_pr'
		);
		expect( Object.keys( metadata.on ) ).toEqual( [ 'workflow_call' ] );
		expect( Object.keys( target.on ) ).toEqual( [ 'pull_request' ] );
		expect( release.on.pull_request_target ).toBeUndefined();
	} );

	it( 'routes an exact merged release and validates against the previous master', async () => {
		const { run } = fixture();
		expect( await run( release.jobs.route ) ).toEqual( {
			kind: 'release',
			number: '42',
		} );
		expect(
			await run( release.jobs.authorize, { RELEASE_PR: '42' } )
		).toMatchObject( {
			version: '2.7.5',
			merge_sha: 'merged',
			base_sha: 'previous',
		} );
	} );

	it( 'only routes the exact same-repository master merge', async () => {
		const { run, results, pull } = fixture();
		for ( const pr of [
			{ merged_at: null },
			{ merge_commit_sha: 'different' },
			{ base: { ref: 'develop' } },
			{
				head: {
					ref: 'release/2.7.5',
					repo: { full_name: 'fork/plugin' },
				},
			},
			{ head: { ...pull.head, ref: 'fix/ordinary' } },
		] ) {
			results.commits = [ { ...pull, ...pr } ];
			expect( await run( release.jobs.route ) ).toEqual( {} );
		}
		results.commits = [];
		expect( await run( release.jobs.route ) ).toEqual( {} );
		results.commits = [ pull, pull ];
		await expect( run( release.jobs.route ) ).rejects.toThrow(
			'Ambiguous'
		);
	} );

	it( 'retries an association delayed by GitHub indexing', async () => {
		const { run, results, pull } = fixture();
		let attempts = 0;
		Object.defineProperty( results, 'commits', {
			get: () => ( ++attempts === 1 ? [] : [ pull ] ),
		} );
		expect( await run( release.jobs.route ) ).toMatchObject( {
			kind: 'release',
		} );
		expect( attempts ).toBe( 2 );
	} );

	it( 'checks the merger, master tip and existing tag even on manual retries', async () => {
		const { run, context, rest } = fixture();
		const env = { RELEASE_PR: '42' };
		context.eventName = 'workflow_dispatch';
		expect( await run( release.jobs.route, env ) ).toMatchObject( {
			kind: 'release',
		} );
		expect( await run( release.jobs.authorize, env ) ).toMatchObject( {
			base_sha: 'parent',
		} );
		rest.git.getRef = () => ( { data: { object: { sha: 'wrong' } } } );
		await expect( run( release.jobs.authorize, env ) ).rejects.toThrow(
			'points elsewhere'
		);
		rest.repos.getBranch = () => ( { data: { commit: { sha: 'newer' } } } );
		await expect( run( release.jobs.authorize, env ) ).rejects.toThrow(
			'stale'
		);
		rest.repos.getCollaboratorPermissionLevel = () => ( {
			data: { permission: 'read' },
		} );
		await expect( run( release.jobs.authorize, env ) ).rejects.toThrow(
			'permission'
		);
	} );

	it( 'keeps metadata retries separate and rejects code changes', async () => {
		const { run, context, results } = fixture(
			'wordpress-org/screenshots'
		);
		const env = { METADATA_PR: '42' };
		expect( await run( release.jobs.route ) ).toMatchObject( {
			kind: 'metadata',
		} );
		expect( await run( metadata.jobs.authorize, env ) ).toMatchObject( {
			should_sync: 'true',
		} );
		context.eventName = 'repository_dispatch';
		expect( await run( release.jobs.route, env ) ).toMatchObject( {
			kind: 'metadata',
		} );
		results.files.push( { filename: 'content-control.php' } );
		await expect( run( metadata.jobs.authorize, env ) ).rejects.toThrow(
			'may only change'
		);
	} );

	it( 'allows release branches and redirects ordinary internal PRs', async () => {
		const { run, pull } = fixture();
		expect( await run( target.jobs.redirect ) ).toBe( 'allow' );
		pull.head.ref = 'fix/ordinary';
		expect( await run( target.jobs.redirect ) ).toBe( 'retarget' );
		pull.head.repo = null;
		await expect( run( target.jobs.redirect ) ).rejects.toThrow(
			'develop'
		);
	} );
} );
