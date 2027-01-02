import { describe, expect, it } from 'vitest';
import {
	countStatuses,
	shouldResetStatus,
	movePriority,
} from '../../../packages/settings-page/src/restrictions-view/list-logic';
import type { Restriction } from '../../../packages/core-data/src/restrictions/types';

const restriction = ( id: number, priority: number, status = 'publish' ) =>
	( { id, priority, status } ) as Restriction;

describe( 'restriction list', () => {
	it( 'preserves a bookmarked status until a successful load and resets after the last removal', () => {
		expect( shouldResetStatus( 'draft', [], false, false ) ).toBe( false );
		expect( shouldResetStatus( 'draft', [], true, true ) ).toBe( false );
		expect(
			shouldResetStatus(
				'draft',
				[ restriction( 1, 0, 'draft' ) ],
				true,
				false
			)
		).toBe( false );
		expect( shouldResetStatus( 'draft', [], true, false ) ).toBe( true );
	} );
	it( 'reorders remaining restrictions after bulk deletion leaves priority gaps', () => {
		const remaining = [ restriction( 7, 6 ), restriction( 6, 5 ) ];
		expect( movePriority( remaining, remaining, 7, -1 ) ).toEqual( [
			restriction( 7, 0 ),
			restriction( 6, 1 ),
		] );
	} );

	it( 'keeps hidden restrictions in the global ordering', () => {
		const all = [
			restriction( 1, 0 ),
			restriction( 2, 1, 'draft' ),
			restriction( 3, 2 ),
		];
		expect( movePriority( all, [ all[ 0 ], all[ 2 ] ], 3, -1 ) ).toEqual( [
			restriction( 3, 0 ),
			restriction( 1, 2 ),
		] );
	} );

	it( 'orders filtered records across the 100-record boundary', () => {
		const all = Array.from( { length: 101 }, ( _, i ) =>
			restriction( i + 1, i, i === 0 || i === 100 ? 'draft' : 'publish' )
		);
		expect( countStatuses( all ) ).toMatchObject( { all: 101, draft: 2 } );
		expect(
			movePriority( all, [ all[ 0 ], all[ 100 ] ], 101, -1 )
		).toEqual( [
			restriction( 101, 0, 'draft' ),
			restriction( 1, 100, 'draft' ),
		] );
	} );

	it( 'counts all restrictions independently of the selected status', () => {
		const all = [
			restriction( 1, 0 ),
			restriction( 2, 1, 'draft' ),
			restriction( 3, 2, 'draft' ),
		];
		expect( countStatuses( all ) ).toEqual( {
			all: 3,
			publish: 1,
			draft: 2,
		} );
		all[ 0 ].status = 'draft';
		expect( countStatuses( all ) ).toEqual( { all: 3, draft: 3 } );
	} );
} );
