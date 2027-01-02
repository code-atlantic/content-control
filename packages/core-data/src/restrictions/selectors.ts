import { applyFilters } from '@wordpress/hooks';

import { Status } from '../constants';
import { restrictionDefaults } from './constants';

import type { Statuses } from '../constants';

import type {
	AppNotice,
	EditorId,
	Restriction,
	RestrictionsState,
	RestrictionsStore,
} from './types';

/**
 * Get notices.
 *
 * @param {RestrictionsState} state Current state.
 *
 * @return {AppNotice[]} Notices.
 */
export const getNotices = ( state: RestrictionsState ): AppNotice[] =>
	state.notices || [];

/**
 * Get all restrictions.
 *
 * @param {RestrictionsState} state Current state.
 *
 * @return {Restriction[]} Restrictions.
 */
export const getRestrictions = ( state: RestrictionsState ): Restriction[] =>
	state.restrictions || [];

export const hasLoadedRestrictions = ( state: RestrictionsState ): boolean =>
	state.restrictionsLoaded === true;

/**
 * Get current values for given restriction id.
 *
 * @param {RestrictionsState} state Current state.
 * @param {number}            id    Restriction ID.
 *
 * @return {Restriction} Restriction.
 */
export const getRestriction = (
	state: RestrictionsState,
	id: Restriction[ 'id' ] | null | undefined
): Restriction | undefined =>
	getRestrictions( state ).find( ( restriction ) => restriction.id === id );

/**
 * Check if the editor is active.
 *
 * @param {RestrictionsState} state Current state.
 *
 * @return {boolean} If editor is active.
 */
export const isEditorActive = ( state: RestrictionsState ): boolean => {
	const editorId = state?.editor?.id;

	if ( typeof editorId === 'string' && editorId === 'new' ) {
		return true;
	}

	return typeof editorId === 'number' && editorId > 0;
};

/**
 * Check if the editor is active.
 *
 * @param {RestrictionsState} state Current state.
 *
 * @return {number|"new"|undefined} If editor is active.
 */
export const getEditorId = ( state: RestrictionsState ): EditorId =>
	state?.editor?.id;

/**
 * Get current editor values.
 *
 * @param {RestrictionsState} state Current state.
 *
 * @return {Restriction|undefined} If editor is active.
 */
export const getEditorValues = (
	state: RestrictionsState
): RestrictionsState[ 'editor' ][ 'values' ] => state?.editor?.values;

/**
 * Get the next priority number for new restriction.
 *
 * @param  state Current state.
 * @return {number} Next priority number.
 */
export const getNextPriority = ( state: RestrictionsState ): number => {
	const restrictions = getRestrictions( state );

	if ( restrictions.length === 0 ) {
		return 0;
	}

	// Get restriction with lowest priority (higher number = lower priority).
	const lowestPriority = restrictions.reduce( ( lowest, restriction ) => {
		if ( restriction.priority > lowest ) {
			return restriction.priority;
		}

		return lowest;
	}, 0 );

	return lowestPriority + 1;
};

export const getRestrictionDefaults = (
	state: RestrictionsState
): Restriction => {
	const priority = getNextPriority( state );

	const defaults = applyFilters(
		'contentControl.defaultRestrictionValues',
		restrictionDefaults
	) as Restriction;

	return {
		...defaults,
		priority,
	};
};

/**
 * Get current status for dispatched action.
 *
 * @param {RestrictionsState}                state      Current state.
 * @param {RestrictionsStore['ActionNames']} actionName Action name to check.
 *
 * @return {string} Current status for dispatched action.
 */
export const getDispatchStatus = (
	state: RestrictionsState,
	actionName: RestrictionsStore[ 'ActionNames' ]
): Statuses | undefined => state?.dispatchStatus?.[ actionName ]?.status;

/**
 * Check if action is dispatching.
 *
 * @param {RestrictionsState}                                                   state       Current state.
 * @param {RestrictionsStore['ActionNames']|RestrictionsStore['ActionNames'][]} actionNames Action name or array of names to check.
 *
 * @return {boolean} True if is dispatching.
 */
export const isDispatching = (
	state: RestrictionsState,
	actionNames:
		| RestrictionsStore[ 'ActionNames' ]
		| RestrictionsStore[ 'ActionNames' ][]
): boolean => {
	if ( ! Array.isArray( actionNames ) ) {
		return getDispatchStatus( state, actionNames ) === Status.Resolving;
	}

	let dispatching = false;

	for ( let i = 0; actionNames.length > i; i++ ) {
		dispatching =
			getDispatchStatus( state, actionNames[ i ] ) === Status.Resolving;

		if ( dispatching ) {
			return true;
		}
	}

	return dispatching;
};

/**
 * Check if action has finished dispatching.
 *
 * @param {RestrictionsState}                state      Current state.
 * @param {RestrictionsStore['ActionNames']} actionName Action name to check.
 *
 * @return {boolean} True if dispatched.
 */
export const hasDispatched = (
	state: RestrictionsState,
	actionName: RestrictionsStore[ 'ActionNames' ]
): boolean => {
	const status = getDispatchStatus( state, actionName );

	return !! (
		status &&
		( [ Status.Success, Status.Error ] as string[] ).indexOf( status ) >= 0
	);
};

/**
 * Get dispatch action error if esists.
 *
 * @param {RestrictionsState}                state      Current state.
 * @param {RestrictionsStore['ActionNames']} actionName Action name to check.
 *
 * @return {string|undefined} Current error message.
 */
export const getDispatchError = (
	state: RestrictionsState,
	actionName: RestrictionsStore[ 'ActionNames' ]
): string | { message: string; [ key: string ]: any } | undefined =>
	state?.dispatchStatus?.[ actionName ]?.error;
