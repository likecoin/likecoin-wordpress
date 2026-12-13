/**
 * 3ook.com Book block.
 *
 * Rendered on the server from the store page's Open Graph tags, so it saves
 * no markup of its own.
 */
import { registerBlockType } from '@wordpress/blocks';

import './style.scss';
import Edit from './edit';
import metadata from './block.json';

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
