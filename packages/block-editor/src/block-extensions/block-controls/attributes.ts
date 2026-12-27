import { applyFilters } from '@wordpress/hooks';

import { blockControlsEnabled } from './utils';

import type { BlockSupports, BlockType } from '@wordpress/blocks';

import type { Mutable } from '../../types';

/**
 * Add custom attributes for handling & targeting & visibility.
 *
 * @param {BlockType} settings Settings for the block.
 *
 * @return {BlockType} settings Modified settings.
 */
const addAttributes = (
	settings: Mutable<
		BlockType & { supports: BlockSupports & { [ key: string ]: any } }
	>
): BlockType => {
	const enabled = blockControlsEnabled( settings );

	// Add contentControl support property to blocks for easy detection.
	settings.supports = {
		...settings.supports,
		contentControl: enabled,
	};

	// Check if block has controls enabled.d
	if ( enabled ) {
		settings.attributes = {
			...settings.attributes,
			...controlAttributes( settings ),
		};
	}

	return settings;
};

/**
 * Get list of control attributes.
 *
 * @param {Object} settings Settings for the block.
 * @return {Object} attributes Modified settings.
 */
const controlAttributes = ( settings: object ): object => {
	/**
	 * Filter the control attributes.
	 *
	 * @param {Object} attributes Attributes for the block.
	 * @param {Object} settings   Settings for the block.
	 *
	 * @return {Object} Modified attributes.
	 */
	return applyFilters(
		'contentControl.blockControls.controlAttributes',
		{
			contentControls: {
				type: 'object',
				properties: {
					enabled: {
						type: 'boolean',
						default: false,
					},
					rules: {
						type: 'object',
						properties: {
							device: {
								type: 'array',
								items: {
									type: 'object',
									properties: {
										mobile: {
											type: 'string',
										},
										tablet: {
											type: 'string',
										},
										device: {
											type: 'string',
										},
									},
								},
							},
							user: {
								type: 'object',
								properties: {
									userStatus: {
										type: 'string',
									},
									userRoles: {
										type: 'array',
										items: {
											type: 'string',
										},
									},
									rolesMatch: {
										type: 'string',
									},
								},
							},
						},
					},
				},
			},
		},
		settings
	) as object;
};

export { addAttributes, controlAttributes };
