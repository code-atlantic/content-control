import React from 'react';
import { act, create } from 'react-test-renderer';
import { beforeAll, describe, expect, it, vi } from 'vitest';

const fixture = vi.hoisted( () => ( { count: 1000 } ) );
vi.mock(
	'../../packages/rule-engine/node_modules/@wordpress/element',
	() => React
);
vi.mock( '../../packages/rule-engine/node_modules/@wordpress/compose', () => ( {
	useInstanceId: () => 1,
} ) );
vi.mock( '../../packages/rule-engine/node_modules/@wordpress/i18n', () => ( {
	__: ( text: string ) => text,
} ) );
vi.mock( '../../packages/rule-engine/node_modules/@wordpress/icons', () => ( {
	arrowDown: 'down',
	arrowUp: 'up',
} ) );
vi.mock( '@content-control/utils', () => ( { noop: () => {} } ) );
vi.mock(
	'../../packages/rule-engine/node_modules/@wordpress/components',
	() => ( {
		Button: ( props: any ) => <button { ...props } />,
		KeyboardShortcuts: ( props: any ) => <section { ...props } />,
		Popover: ( props: any ) => <aside>{ props.children }</aside>,
		TextControl: React.forwardRef( ( props: any, ref: any ) => (
			<input { ...props } ref={ ref } />
		) ),
	} )
);
vi.mock( '../../packages/rule-engine/src/contexts', () => ( {
	useRules: () => ( {
		getRules: () =>
			Array.from( { length: fixture.count }, ( _, i ) => ( {
				name: `rule-${ i }`,
				verbs: [ 'is', 'is not' ],
			} ) ),
	} ),
	useOptions: () => ( {
		formatRuleText: (
			rule: { name: string },
			{ notOperand }: { notOperand: boolean }
		) => `Page ${ rule.name } ${ notOperand ? 'not' : 'is' }`,
	} ),
} ) );
vi.mock(
	'../../packages/rule-engine/src/components/rule-item/highlight',
	() => ( { default: ( { text }: { text: string } ) => text } )
);

let Finder: any;
beforeAll( async () => {
	( globalThis as any ).contentControlRuleEngine = { adminUrl: '' };
	Finder = (
		await import(
			'../../packages/rule-engine/src/components/rule-item/finder'
		)
	).default;
} );

describe( 'rule finder interaction', () => {
	it( 'bounds search rendering and reaches later results by keyboard, while preserving empty browsing', () => {
		const onSelect = vi.fn();
		let tree: any;
		act( () => {
			tree = create( <Finder onSelect={ onSelect } /> );
		} );
		const input = () => tree.root.findByType( 'input' );
		const options = () => tree.root.findAllByProps( { role: 'option' } );
		const shortcuts = () =>
			tree.root.findByType( 'section' ).props.shortcuts;
		act( () => {
			input().props.onChange( 'page' );
		} );
		expect( options() ).toHaveLength( 12 ); // ten matches, show more, upsell
		expect( options()[ 10 ].children ).toContain( 'Show more results' );
		for ( let i = 0; i < 11; i++ )
			act( () => {
				shortcuts().down();
			} );
		act( () => {
			shortcuts().enter();
		} );
		expect( options() ).toHaveLength( 22 );
		act( () => {
			shortcuts().enter();
		} );
		expect( onSelect ).toHaveBeenCalledWith( {
			name: 'rule-5',
			notOperand: false,
		} );
		act( () => {
			input().props.onChange( 'page rule-999' );
		} );
		expect( options() ).toHaveLength( 3 );
		act( () => {
			input().props.onChange( 'page' );
		} );
		expect( options() ).toHaveLength( 12 );
		act( () => {
			input().props.onChange( '' );
		} );
		act( () => {
			shortcuts().down();
		} );
		expect( options() ).toHaveLength( 2001 );
		act( () => {
			tree.unmount();
		} );
	} );
} );
