import type { Block, BlockType } from '@wordpress/blocks';
import type { ControlGroups } from './model';

export interface BlockControls {
	enabled: boolean;
	rules: ControlGroups;
}

export type BlockControlAttrs = {
	contentControls?: BlockControls;
	[ key: string ]: unknown;
};

export type BlockWithControls = BlockType< BlockControlAttrs >;

export type BlockInstanceWithControls = Block< BlockControlAttrs >;
