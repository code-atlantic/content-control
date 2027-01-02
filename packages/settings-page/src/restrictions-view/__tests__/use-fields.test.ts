const { applyFilters } = vi.hoisted( () => ( { applyFilters: vi.fn() } ) );

vi.mock( '@wordpress/hooks', () => ( { applyFilters } ) );
vi.mock( '@wordpress/data', () => ( {
	useDispatch: () => ( { updateEditorValues: vi.fn() } ),
	useSelect: () => ( { values: { settings: {} } } ),
} ) );
vi.mock( '@wordpress/element', () => ( {
	useCallback: ( callback: unknown ) => callback,
	useMemo: ( callback: () => unknown ) => callback(),
} ) );
vi.mock( '@content-control/core-data', () => ( { restrictionsStore: {} } ) );

import useFields from '../use-fields';

describe( 'getTabFields', () => {
	beforeEach( () => {
		applyFilters.mockReset();
	} );

	it( 'sorts extension fields without mutating them and preserves equal-priority order', () => {
		const fields = Object.freeze( [
			{ id: 'later', priority: 20, component: 'later' },
			{ id: 'first', priority: 10, component: 'first' },
			{ id: 'second', priority: 10, component: 'second' },
		] );
		applyFilters.mockImplementation( ( name, value ) =>
			name === 'contentControl.restrictionEditor.tabFields.general'
				? fields
				: value
		);

		const result = useFields().getTabFields( 'general' );

		expect( result.map( ( field ) => field.id ) ).toEqual( [
			'first',
			'second',
			'later',
		] );
		expect( fields.map( ( field ) => field.id ) ).toEqual( [
			'later',
			'first',
			'second',
		] );
	} );
} );
