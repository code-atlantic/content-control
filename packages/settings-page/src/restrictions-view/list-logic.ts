import type {
	Restriction,
	RestrictionStatuses,
} from '@content-control/core-data';

export const countStatuses = ( restrictions: Restriction[] ) =>
	restrictions.reduce< Partial< Record< RestrictionStatuses, number > > >(
		( counts, restriction ) => {
			counts.all = ( counts.all ?? 0 ) + 1;
			counts[ restriction.status ] =
				( counts[ restriction.status ] ?? 0 ) + 1;
			return counts;
		},
		{ all: 0 }
	);

export const shouldResetStatus = (
	status: string | null | undefined,
	restrictions: Restriction[],
	hasLoaded: boolean,
	isLoading: boolean
) =>
	hasLoaded &&
	! isLoading &&
	!! status &&
	status !== 'all' &&
	( countStatuses( restrictions )[ status ] ?? 0 ) === 0;

export const movePriority = (
	restrictions: Restriction[],
	visibleRestrictions: Restriction[],
	id: number,
	direction: -1 | 1
): Restriction[] => {
	const visible = [ ...visibleRestrictions ].sort(
		( a, b ) => a.priority - b.priority
	);
	const index = visible.findIndex( ( restriction ) => restriction.id === id );
	const target = visible[ index + direction ];
	if ( index < 0 || ! target ) {
		return [];
	}

	const ordered = [ ...restrictions ].sort(
		( a, b ) => a.priority - b.priority
	);
	const currentIndex = ordered.findIndex(
		( restriction ) => restriction.id === id
	);
	const targetIndex = ordered.findIndex(
		( restriction ) => restriction.id === target.id
	);
	if ( currentIndex < 0 || targetIndex < 0 ) {
		return [];
	}
	[ ordered[ currentIndex ], ordered[ targetIndex ] ] = [
		ordered[ targetIndex ],
		ordered[ currentIndex ],
	];
	return ordered.flatMap( ( restriction, priority ) =>
		restriction.priority === priority
			? []
			: [ { ...restriction, priority } ]
	);
};
