import { __, sprintf } from '@wordpress/i18n';

import { fetch, fetchPage } from '../controls';
import { appendUrlParams, getErrorMessage } from '../utils';
import { hydrate } from './actions';
import { ACTION_TYPES } from './constants';
import { convertApiRestriction, getResourcePath } from './utils';

import type { Restriction, ApiRestriction } from './types';

const { UPDATE, RESTRICTIONS_FETCH_ERROR } = ACTION_TYPES;

/**
 * Resolves get restrictions requests from the server.
 *
 * @return {Generator} Action object to hydrate store.
 */
export function* getRestrictions() {
	try {
		const restrictions: ApiRestriction[] = [];
		const maxPages = 1000;
		let totalPages = 1;
		for ( let page = 1; page <= totalPages; page++ ) {
			const result: { items: ApiRestriction[]; totalPages: number } =
				yield fetchPage(
					appendUrlParams( getResourcePath(), {
						status: [ 'any', 'trash', 'auto-draft' ],
						per_page: 100,
						orderby: 'id',
						order: 'asc',
						page,
						context: 'edit',
					} )
				);
			if (
				! result ||
				! Array.isArray( result.items ) ||
				! Number.isInteger( result.totalPages ) ||
				result.totalPages < 0 ||
				result.totalPages > maxPages ||
				( page > 1 && result.totalPages !== totalPages )
			) {
				throw new Error( 'Invalid restrictions pagination response.' );
			}
			totalPages = result.totalPages;
			restrictions.push( ...result.items );
		}
		return hydrate( restrictions.map( convertApiRestriction ) );
	} catch ( error ) {
		return {
			type: RESTRICTIONS_FETCH_ERROR,
			message: getErrorMessage( error ),
		};
	}
}

/**
 * Resolves get restrictions requests from the server.
 *
 * @param {number} restrictionId
 *
 * @return {Generator} Action object to update single restriction store.
 */
export function* getRestriction( restrictionId: Restriction[ 'id' ] ) {
	// catch any request errors.
	try {
		// execution will pause here until the `FETCH` control function's return
		// value has resolved.
		const restriction: ApiRestriction = yield fetch(
			appendUrlParams( getResourcePath( restrictionId ), {
				context: 'edit',
			} )
		);

		if ( restriction ) {
			return {
				type: UPDATE,
				restriction: convertApiRestriction( restriction ),
			};
		}

		// if execution arrives here, then thing didn't update in the state so return
		// action object that will add an error to the state about this.
		return {
			type: RESTRICTIONS_FETCH_ERROR,
			message: sprintf(
				/* translators: 1: restriction id */
				__(
					`An error occurred, restriction %d were not loaded.`,
					'content-control'
				),
				restrictionId
			),
		};
	} catch ( error ) {
		// returning an action object that will save the update error to the state.
		return {
			type: RESTRICTIONS_FETCH_ERROR,
			message: getErrorMessage( error ),
		};
	}
}
