import { describe, expect, it } from 'vitest';
import { filterSuggestions } from '../../packages/rule-engine/src/components/rule-item/filter-suggestions';

describe( 'rule finder', () => {
	it( 'keeps matching rules after the first ten suggestions', () => {
		const labels = [
			'Entire Site (Any Page, Post, or Archive)',
			'The Home Page',
			'A Search Result Page',
			'A 404 Error Page',
			'A Page',
			'A Selected Page',
		];
		const options = labels.flatMap( ( label ) =>
			[ 'is', 'is not' ].map( ( verb ) => ( {
				label: `Content ${ verb } ${ label }`,
			} ) )
		);

		expect( filterSuggestions( options, [ 'page' ] ) ).toEqual( options );
		expect( filterSuggestions( options, [ 'SELECTED', 'page' ] ) ).toEqual(
			options.slice( -2 )
		);
	} );
} );
