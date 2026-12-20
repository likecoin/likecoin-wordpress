/**
 * Read the post's text out of its blocks, in order.
 *
 * Only blocks that hold prose are read. Images, embeds, buttons, separators
 * and blocks of other plugins are left out; groups and columns are read
 * through.
 */

const TEXT_BLOCKS = {
	'core/paragraph': [ 'p', 'content' ],
	'core/heading': [ 'h', 'content' ],
	'core/list-item': [ 'li', 'content' ],
	'core/verse': [ 'p', 'content' ],
	'core/preformatted': [ 'p', 'content' ],
	'core/pullquote': [ 'p', 'value' ],
};

const SKIPPED = [
	'core/buttons',
	'core/navigation',
	'core/query',
	'core/comments',
	'core/footnotes',
];

/**
 * Rich text to plain text, with line breaks kept.
 *
 * @param {string|Object} value Rich text: an HTML string or RichTextData.
 * @return {string} Plain text.
 */
export function richToText( value ) {
	if ( value === null || value === undefined ) {
		return '';
	}
	const html =
		typeof value === 'string'
			? value
			: ( value.toHTMLString?.() ?? String( value ) );
	const doc = new window.DOMParser().parseFromString(
		`<body>${ html.replace( /<br\s*\/?>/giu, '\n' ) }</body>`,
		'text/html'
	);
	return ( doc.body.textContent || '' ).trim();
}

/**
 * The post's text blocks, in order.
 *
 * @param {Object[]} blocks Blocks from the block editor.
 * @return {Array<{type: string, text: string}>} Text blocks: p, h or li.
 */
export function textBlocks( blocks ) {
	const out = [];
	( blocks || [] ).forEach( ( block ) => {
		if ( SKIPPED.includes( block.name ) ) {
			return;
		}
		const spec = TEXT_BLOCKS[ block.name ];
		if ( spec ) {
			const text = richToText( block.attributes?.[ spec[ 1 ] ] );
			if ( text ) {
				out.push( { type: spec[ 0 ], text } );
			}
		}
		if ( block.innerBlocks?.length ) {
			out.push( ...textBlocks( block.innerBlocks ) );
		}
	} );
	return out;
}
