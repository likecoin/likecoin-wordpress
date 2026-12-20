/**
 * Break a post into social posts without changing a word of it.
 *
 * Every function here only selects and cuts the writer's own text. Pieces end
 * on sentence boundaries where they can, and the only text added is the post
 * link, an ellipsis and the heading marks of the plain-text version.
 */

const SENTENCE_ENDS = '。！？!?；;…';
const CLAUSE_ENDS = '，,、：:';
const CLOSERS = '」』）)”"’\'】》>]';

/**
 * Length as a person counts it: by character, not by UTF-16 unit.
 *
 * @param {string} text Text.
 * @return {number} Number of characters.
 */
export function charCount( text ) {
	return Array.from( text ).length;
}

/**
 * Cut text after each character in `ends`, keeping closing quotes and
 * trailing spaces with the piece before. A full stop counts only when a space
 * or the end follows it, so 3.5 and example.com stay whole.
 *
 * @param {string} text Text.
 * @param {string} ends Characters that end a piece.
 * @return {string[]} Pieces that join back into `text`.
 */
function cutAfter( text, ends ) {
	const pieces = [];
	let start = 0;
	let i = 0;
	while ( i < text.length ) {
		const c = text[ i ];
		let j = i + 1;
		if ( ends.includes( c ) || c === '.' ) {
			while (
				j < text.length &&
				( ends.includes( text[ j ] ) || text[ j ] === '.' )
			) {
				j++;
			}
			while ( j < text.length && CLOSERS.includes( text[ j ] ) ) {
				j++;
			}
			const atBreak = j === text.length || /\s/.test( text[ j ] );
			if ( ends.includes( c ) || atBreak ) {
				while ( j < text.length && /\s/.test( text[ j ] ) ) {
					j++;
				}
				pieces.push( text.slice( start, j ) );
				start = j;
			}
		}
		i = j;
	}
	if ( start < text.length ) {
		pieces.push( text.slice( start ) );
	}
	return pieces;
}

/**
 * Split text into sentences.
 *
 * @param {string} text Text.
 * @return {string[]} Sentences that join back into `text`.
 */
export function splitSentences( text ) {
	return cutAfter( text, SENTENCE_ENDS );
}

/**
 * Cut a piece longer than `limit` into smaller ones: at clause marks first,
 * and only by count when a clause is still too long.
 *
 * @param {string} text  Text longer than limit.
 * @param {number} limit Most characters a piece may have.
 * @return {string[]} Pieces.
 */
function cutLong( text, limit ) {
	const clauses = cutAfter( text, CLAUSE_ENDS );
	if ( clauses.length > 1 ) {
		return packPieces( clauses, limit );
	}
	const chars = Array.from( text );
	const out = [];
	for ( let i = 0; i < chars.length; i += limit ) {
		out.push( chars.slice( i, i + limit ).join( '' ) );
	}
	return out;
}

/**
 * Join consecutive pieces of one paragraph while they fit.
 *
 * @param {string[]} pieces Pieces that join back into a paragraph.
 * @param {number}   limit  Most characters a chunk may have.
 * @return {string[]} Trimmed chunks.
 */
function packPieces( pieces, limit ) {
	const out = [];
	let current = '';
	pieces.forEach( ( piece ) => {
		if ( charCount( ( current + piece ).trim() ) <= limit ) {
			current += piece;
			return;
		}
		if ( current.trim() ) {
			out.push( current.trim() );
		}
		if ( charCount( piece.trim() ) <= limit ) {
			current = piece;
		} else {
			out.push( ...cutLong( piece.trim(), limit ) );
			current = '';
		}
	} );
	if ( current.trim() ) {
		out.push( current.trim() );
	}
	return out;
}

/**
 * Break paragraphs into a thread of posts, each at most `limit` characters.
 * Short consecutive paragraphs share a post; a long paragraph is cut between
 * sentences. The link goes at the end of the last post.
 *
 * @param {string[]} paragraphs Paragraph texts, in order.
 * @param {string}   url        Post link, or an empty string.
 * @param {number}   limit      Most characters a post may have.
 * @return {string[]} Posts.
 */
export function threadPosts( paragraphs, url, limit = 500 ) {
	const posts = [];
	let current = '';
	paragraphs.forEach( ( paragraph ) => {
		const text = paragraph.trim();
		if ( ! text ) {
			return;
		}
		const joined = current ? `${ current }\n\n${ text }` : text;
		if ( charCount( joined ) <= limit ) {
			current = joined;
			return;
		}
		if ( current ) {
			posts.push( current );
		}
		if ( charCount( text ) <= limit ) {
			current = text;
			return;
		}
		const chunks = packPieces( splitSentences( text ), limit );
		current = chunks.pop();
		posts.push( ...chunks );
	} );
	if ( current ) {
		posts.push( current );
	}
	if ( url ) {
		const last = posts.length ? posts[ posts.length - 1 ] : '';
		if ( last && charCount( `${ last }\n\n${ url }` ) <= limit ) {
			posts[ posts.length - 1 ] = `${ last }\n\n${ url }`;
		} else {
			posts.push( url );
		}
	}
	return posts;
}

/**
 * One caption of at most `limit` characters: the post from the start, cut at
 * the last sentence or paragraph end that fits, then an ellipsis and the link.
 *
 * @param {string[]} paragraphs Paragraph texts, in order.
 * @param {string}   url        Post link, or an empty string.
 * @param {number}   limit      Most characters the caption may have.
 * @return {string} Caption.
 */
export function caption( paragraphs, url, limit = 2200 ) {
	const full = paragraphs
		.map( ( p ) => p.trim() )
		.filter( Boolean )
		.join( '\n\n' );
	const link = url ? `\n\n${ url }` : '';
	if ( charCount( full + link ) <= limit ) {
		return full + link;
	}
	const budget = limit - charCount( `…${ link }` );
	let cut = '';
	let sofar = '';
	for ( const sentence of splitSentences( full ) ) {
		sofar += sentence;
		if ( charCount( sofar.trimEnd() ) > budget ) {
			break;
		}
		cut = sofar;
	}
	if ( ! cut ) {
		cut = Array.from( full ).slice( 0, budget ).join( '' );
	}
	return `${ cut.trimEnd() }…${ link }`;
}

/**
 * The whole post as plain text, for places with no formatting such as a
 * Facebook post: the title first, headings marked with full-width ＃ and a
 * space so they don't turn into hashtags, list items with a bullet.
 *
 * @param {string}                              title  Post title.
 * @param {Array<{type: string, text: string}>} blocks Text blocks from the post.
 * @param {string}                              url    Post link, or an empty string.
 * @return {string} Plain text.
 */
export function plainText( title, blocks, url ) {
	const parts = [];
	if ( title.trim() ) {
		parts.push( `＃ ${ title.trim() }` );
	}
	let list = [];
	const flush = () => {
		if ( list.length ) {
			parts.push( list.join( '\n' ) );
			list = [];
		}
	};
	blocks.forEach( ( { type, text } ) => {
		if ( type === 'li' ) {
			list.push( `• ${ text }` );
			return;
		}
		flush();
		parts.push( type === 'h' ? `＃＃ ${ text }` : text );
	} );
	flush();
	if ( url ) {
		parts.push( url );
	}
	return parts.join( '\n\n' );
}

/**
 * Whether every line of a piece, less the link and the marks this file adds,
 * is the writer's own text. Spaces are ignored, since breaks move.
 *
 * @param {string} piece  A post, caption or plain text.
 * @param {string} source All the post's text.
 * @param {string} url    Post link, or an empty string.
 * @return {boolean} True when nothing was changed.
 */
export function isVerbatim( piece, source, url ) {
	const flat = ( text ) => text.replace( /\s+/gu, '' );
	const whole = flat( source );
	return piece
		.split( '\n' )
		.map( ( line ) =>
			line
				.replace( /^＃＃? /u, '' )
				.replace( /^• /u, '' )
				.replace( /…$/u, '' )
		)
		.filter( ( line ) => line.trim() && line.trim() !== url )
		.every( ( line ) => whole.includes( flat( line ) ) );
}
