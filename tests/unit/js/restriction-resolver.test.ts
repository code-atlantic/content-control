import { beforeAll, describe, expect, it, vi } from 'vitest';

vi.stubGlobal( 'wpApiSettings', { root: '/wp-json/', nonce: 'test' } );

let getRestrictions: typeof import('../../../packages/core-data/src/restrictions/resolvers').getRestrictions;
beforeAll( async () => {
	( { getRestrictions } = await import(
		'../../../packages/core-data/src/restrictions/resolvers'
	) );
} );

const records = ( start: number, count: number ) =>
	Array.from( { length: count }, ( _, i ) => ( {
		id: start + i,
		title: `Restriction ${ start + i }`,
		excerpt: '',
		status: 'draft',
		priority: start + i,
	} ) );

describe( 'restriction resolver pagination', () => {
	it.each( [ 100, 101 ] )( 'hydrates all %i records once', ( count ) => {
		const resolver = getRestrictions();
		const first = resolver.next();
		expect( first.value ).toMatchObject( {
			type: 'FETCH_PAGE',
			path: expect.stringContaining( 'page=1' ),
		} );
		const next = resolver.next( {
			items: records( 1, 100 ),
			totalPages: count === 100 ? 1 : 2,
		} );
		if ( count === 100 ) {
			expect( next.done ).toBe( true );
			expect( next.value ).toMatchObject( {
				type: 'HYDRATE',
				restrictions: expect.arrayContaining( [
					expect.objectContaining( { id: 100 } ),
				] ),
			} );
		} else {
			expect( next.value ).toMatchObject( {
				type: 'FETCH_PAGE',
				path: expect.stringContaining( 'page=2' ),
			} );
			const done = resolver.next( {
				items: records( 101, 1 ),
				totalPages: 2,
			} );
			expect( done.done ).toBe( true );
			expect( ( done.value as any ).restrictions ).toHaveLength( 101 );
		}
	} );
	it( 'does not hydrate a partial result on a later failure or excessive page count', () => {
		const resolver = getRestrictions();
		resolver.next();
		resolver.next( { items: records( 1, 100 ), totalPages: 2 } );
		expect( resolver.throw!( new Error( 'failed' ) ).value ).toMatchObject(
			{ type: 'RESTRICTIONS_FETCH_ERROR' }
		);
		const bounded = getRestrictions();
		bounded.next();
		expect(
			bounded.next( { items: [], totalPages: 1001 } ).value
		).toMatchObject( { type: 'RESTRICTIONS_FETCH_ERROR' } );
	} );
} );
