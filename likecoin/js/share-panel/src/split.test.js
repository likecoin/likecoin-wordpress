// @vitest-environment jsdom
import { describe, expect, it } from 'vitest';

import {
	caption,
	charCount,
	isVerbatim,
	plainText,
	splitSentences,
	threadPosts,
} from './split';
import { richToText, textBlocks } from './extract';

const URL = 'https://example.com/post/';

const zh = [
	'我們都知道，自由不是理所當然的。很多人以為，只要不說話，就不會有事；但沉默本身，也是一種選擇。',
	'「你為什麼還要寫？」朋友問我。我說：因為還有人在讀。',
	'重建・香港 2026.09.04',
];

const flat = ( s ) => s.replace( /\s+/gu, '' );

describe( 'splitSentences', () => {
	it( 'cuts after Chinese marks and keeps closing quotes', () => {
		expect( splitSentences( zh[ 1 ] ) ).toEqual( [
			'「你為什麼還要寫？」',
			'朋友問我。',
			'我說：因為還有人在讀。',
		] );
	} );

	it( 'keeps decimals and domains whole', () => {
		expect(
			splitSentences(
				'It costs 3.5 dollars at example.com. Then "go." Done'
			)
		).toEqual( [
			'It costs 3.5 dollars at example.com. ',
			'Then "go." ',
			'Done',
		] );
	} );

	it( 'joins back into the text', () => {
		const text = zh.join( '\n\n' );
		expect( splitSentences( text ).join( '' ) ).toBe( text );
	} );
} );

describe( 'threadPosts', () => {
	it( 'packs short paragraphs and puts the link last', () => {
		const posts = threadPosts( zh, URL, 500 );
		expect( posts ).toEqual( [ `${ zh.join( '\n\n' ) }\n\n${ URL }` ] );
	} );

	it( 'never goes over the limit and cuts between sentences', () => {
		const long = zh[ 0 ].repeat( 20 );
		const posts = threadPosts( [ long, zh[ 1 ] ], URL, 500 );
		posts.forEach( ( post ) =>
			expect( charCount( post ) ).toBeLessThanOrEqual( 500 )
		);
		posts
			.slice( 0, -1 )
			.forEach( ( post ) => expect( post ).toMatch( /[。；」]$/u ) );
		expect( flat( posts.join( '' ) ) ).toBe( flat( long + zh[ 1 ] + URL ) );
	} );

	it( 'falls back to clauses, then to a count', () => {
		const clause = '一二三四五六七八九十，'.repeat( 10 );
		const posts = threadPosts( [ clause, '甲'.repeat( 120 ) ], '', 50 );
		posts.forEach( ( post ) =>
			expect( charCount( post ) ).toBeLessThanOrEqual( 50 )
		);
		expect( flat( posts.join( '' ) ) ).toBe(
			flat( clause + '甲'.repeat( 120 ) )
		);
	} );

	it( 'gives the link its own post when the last is full', () => {
		const posts = threadPosts( [ '字'.repeat( 499 ) + '。' ], URL, 500 );
		expect( posts ).toHaveLength( 2 );
		expect( posts[ 1 ] ).toBe( URL );
	} );

	it( 'counts characters, not UTF-16 units', () => {
		const emoji = '😀'.repeat( 300 );
		expect( threadPosts( [ emoji ], '', 300 ) ).toEqual( [ emoji ] );
	} );
} );

describe( 'caption', () => {
	it( 'keeps a short post whole', () => {
		expect( caption( zh, URL ) ).toBe(
			`${ zh.join( '\n\n' ) }\n\n${ URL }`
		);
	} );

	it( 'cuts at the last sentence that fits', () => {
		const paragraphs = Array( 80 ).fill( zh[ 0 ] );
		const text = caption( paragraphs, URL, 2200 );
		expect( charCount( text ) ).toBeLessThanOrEqual( 2200 );
		expect( text.endsWith( `…\n\n${ URL }` ) ).toBe( true );
		expect( text ).toMatch( /[。；]…\n\n/u );
		const body = text.slice( 0, -`…\n\n${ URL }`.length );
		expect( paragraphs.join( '\n\n' ).startsWith( body ) ).toBe( true );
	} );
} );

describe( 'plainText', () => {
	it( 'marks the title and headings without making hashtags', () => {
		const text = plainText(
			'標題',
			[
				{ type: 'p', text: '第一段。' },
				{ type: 'h', text: '小標題' },
				{ type: 'li', text: '一' },
				{ type: 'li', text: '二' },
				{ type: 'p', text: '完。' },
			],
			URL
		);
		expect( text ).toBe(
			`＃ 標題\n\n第一段。\n\n＃＃ 小標題\n\n• 一\n• 二\n\n完。\n\n${ URL }`
		);
	} );
} );

describe( 'isVerbatim', () => {
	const source = [ '標題', ...zh ].join( '\n' );

	it( 'passes every piece made from the post', () => {
		const pieces = [
			...threadPosts( zh, URL, 40 ),
			caption( zh, URL, 60 ),
			plainText(
				'標題',
				zh.map( ( text ) => ( { type: 'p', text } ) ),
				URL
			),
		];
		pieces.forEach( ( piece ) =>
			expect( isVerbatim( piece, source, URL ) ).toBe( true )
		);
	} );

	it( 'catches a changed character', () => {
		expect(
			isVerbatim( zh[ 0 ].replace( '自由', '自在' ), source, URL )
		).toBe( false );
	} );
} );

describe( 'textBlocks', () => {
	it( 'reads prose blocks in order and skips the rest', () => {
		const blocks = [
			{
				name: 'core/paragraph',
				attributes: { content: 'A<br>B &amp; <em>C</em>' },
			},
			{ name: 'core/image', attributes: { caption: 'photo' } },
			{
				name: 'core/group',
				attributes: {},
				innerBlocks: [
					{ name: 'core/heading', attributes: { content: 'H' } },
					{
						name: 'core/list',
						attributes: {},
						innerBlocks: [
							{
								name: 'core/list-item',
								attributes: { content: 'one' },
							},
						],
					},
				],
			},
			{
				name: 'core/buttons',
				attributes: {},
				innerBlocks: [
					{ name: 'core/button', attributes: { text: 'Buy' } },
				],
			},
			{ name: 'core/paragraph', attributes: { content: '' } },
		];
		expect( textBlocks( blocks ) ).toEqual( [
			{ type: 'p', text: 'A\nB & C' },
			{ type: 'h', text: 'H' },
			{ type: 'li', text: 'one' },
		] );
	} );

	it( 'reads rich text objects', () => {
		expect(
			richToText( { toHTMLString: () => '<strong>x</strong>' } )
		).toBe( 'x' );
	} );
} );
