/**
 * 3ook.com Book block.
 *
 * Rendered on the server from the store page's Open Graph tags, so it saves
 * no markup of its own.
 */
import { registerBlockType } from '@wordpress/blocks';
import { registerPlugin } from '@wordpress/plugins';

import './style.scss';
import './editor.scss';
import Edit from './edit';
import PostBookPanel from './post-panel';
import metadata from './block.json';

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );

// The post editor panel for the book shown at the end of each post.
registerPlugin( 'likecoin-3ook-book', { render: PostBookPanel } );
