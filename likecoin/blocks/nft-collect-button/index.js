/**
 * Retired LikeCoin block.
 *
 * The block is kept registered so that posts containing it still open
 * without a validation error. It saves nothing and is rendered on the server
 * as an empty string, so the iframe stored in older posts is never shown.
 */
import { registerBlockType } from '@wordpress/blocks';

import Edit from './edit';
import deprecatedSave from './deprecated-save';
import metadata from './block.json';

registerBlockType(metadata.name, {
  edit: Edit,
  save: () => null,
  deprecated: [
    {
      attributes: metadata.attributes,
      supports: { align: true, html: false },
      save: deprecatedSave,
    },
  ],
});
