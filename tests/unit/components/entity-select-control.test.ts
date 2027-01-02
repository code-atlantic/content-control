import { describe, expect, it } from 'vitest';
import { indexOptionsById } from '../../../packages/components/src/entity-select-control/options-by-id';

const option = ( id: number | string, name: string ) => ( { id, name } );

describe( 'entity option lookup', () => {
	it( 'indexes a large suggestion list, preserving the first match and suggestion precedence', () => {
		const suggestions = Array.from( { length: 5000 }, ( _, id ) =>
			option( id + 1, `Result ${ id + 1 }` )
		);
		suggestions.push( option( '5000', 'Duplicate' ) );
		const lookup = indexOptionsById( suggestions, [
			option( 5000, 'Saved duplicate' ),
			option( 6000, 'Saved only' ),
		] );
		expect( lookup.size ).toBe( 5001 );
		expect( lookup.get( '5000' )?.name ).toBe( 'Result 5000' );
		expect( lookup.get( '6000' )?.name ).toBe( 'Saved only' );
		expect( lookup.get( '06000' ) ).toBeUndefined();
		expect( lookup.get( 'missing' ) ).toBeUndefined();
	} );

	it( 'retains the first saved selection when suggestions are unavailable', () => {
		const lookup = indexOptionsById( null, [
			option( 12, 'Saved first' ),
			option( '12', 'Saved duplicate' ),
		] );
		expect( lookup.get( '12' )?.name ).toBe( 'Saved first' );
		expect( lookup.get( '42' ) ).toBeUndefined();
		expect( indexOptionsById( null, null ).size ).toBe( 0 );
	} );
} );
