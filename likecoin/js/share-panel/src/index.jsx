/**
 * Share panel: copy the post for social media, word for word.
 *
 * The writer's text is selected and cut, never rewritten: each piece ends on a
 * sentence where it can, and is checked against the post before it is shown.
 */
import { __, _n, sprintf } from '@wordpress/i18n';
import { useSelect } from '@wordpress/data';
import { useMemo, useState } from '@wordpress/element';
import { parse } from '@wordpress/blocks';
import { registerPlugin } from '@wordpress/plugins';
import {
	Button,
	ExternalLink,
	Modal,
	Notice,
	TabPanel,
} from '@wordpress/components';
import PropTypes from 'prop-types';

import './index.css';
import { textBlocks } from './extract';
import {
	caption,
	charCount,
	isVerbatim,
	plainText,
	threadPosts,
} from './split';

const THREADS_LIMIT = 500;
const INSTAGRAM_LIMIT = 2200;

/**
 * A button that copies text and says so.
 *
 * @param {Object} props      Component props.
 * @param {string} props.text Text to copy.
 * @return {Element} Element to render.
 */
function CopyButton( { text } ) {
	const [ copied, setCopied ] = useState( false );
	const copy = async () => {
		try {
			await window.navigator.clipboard.writeText( text );
			setCopied( true );
			window.setTimeout( () => setCopied( false ), 2000 );
		} catch {
			setCopied( false );
		}
	};
	return (
		<Button variant="secondary" size="compact" onClick={ copy }>
			{ copied ? __( 'Copied', 'likecoin' ) : __( 'Copy', 'likecoin' ) }
		</Button>
	);
}

CopyButton.propTypes = {
	text: PropTypes.string.isRequired,
};

/**
 * One piece of text with its count and a Copy button.
 *
 * @param {Object} props       Component props.
 * @param {string} props.label What the piece is.
 * @param {string} props.text  The piece.
 * @param {number} props.limit Most characters allowed, or 0 for none.
 * @return {Element} Element to render.
 */
function Piece( { label, text, limit } ) {
	const count = charCount( text );
	return (
		<div className="likecoin-share__piece">
			<div className="likecoin-share__piece-head">
				<strong>{ label }</strong>
				<span className="likecoin-share__count">
					{ limit
						? sprintf(
								/* translators: 1: characters used, 2: characters allowed. */
								__( '%1$d / %2$d', 'likecoin' ),
								count,
								limit
							)
						: sprintf(
								/* translators: %d: number of characters. */
								_n(
									'%d character',
									'%d characters',
									count,
									'likecoin'
								),
								count
							) }
				</span>
				<CopyButton text={ text } />
			</div>
			<div className="likecoin-share__text">{ text }</div>
		</div>
	);
}

Piece.propTypes = {
	label: PropTypes.string.isRequired,
	text: PropTypes.string.isRequired,
	limit: PropTypes.number,
};

/**
 * The share kit: the post as a Threads thread, an Instagram caption and
 * plain text.
 *
 * @param {Object} props         Component props.
 * @param {string} props.title   Post title.
 * @param {string} props.content Post content, serialized.
 * @param {string} props.url     Post link.
 * @return {Element} Element to render.
 */
function ShareKit( { title, content, url } ) {
	const kit = useMemo( () => {
		const blocks = textBlocks( parse( content ) );
		const paragraphs = blocks.map( ( b ) => b.text );
		const source = [ title, ...paragraphs ].join( '\n' );
		const thread = threadPosts( paragraphs, url, THREADS_LIMIT );
		const instagram = caption( paragraphs, url, INSTAGRAM_LIMIT );
		const plain = plainText( title, blocks, url );
		const verbatim = [ ...thread, instagram, plain ].every( ( piece ) =>
			isVerbatim( piece, source, url )
		);
		return { paragraphs, thread, instagram, plain, verbatim };
	}, [ title, content, url ] );

	if ( ! kit.paragraphs.length ) {
		return (
			<p>{ __( 'This post has no text to share yet.', 'likecoin' ) }</p>
		);
	}

	const tabs = [
		{ name: 'threads', title: __( 'Threads', 'likecoin' ) },
		{ name: 'instagram', title: __( 'Instagram', 'likecoin' ) },
		{ name: 'plain', title: __( 'Plain text', 'likecoin' ) },
	];

	return (
		<>
			{ ! kit.verbatim && (
				<Notice status="error" isDismissible={ false }>
					{ __(
						'Some of this text does not match the post. Please check it before posting.',
						'likecoin'
					) }
				</Notice>
			) }
			<TabPanel className="likecoin-share__tabs" tabs={ tabs }>
				{ ( tab ) => {
					if ( tab.name === 'threads' ) {
						return (
							<>
								<p className="likecoin-share__help">
									{ __(
										'Post the first one, then add each of the others as a reply to the one before. Each ends on a sentence; the link is in the last.',
										'likecoin'
									) }{ ' ' }
									<ExternalLink
										href={ `https://www.threads.net/intent/post?text=${ encodeURIComponent(
											kit.thread[ 0 ]
										) }` }
									>
										{ __(
											'Start the thread on Threads',
											'likecoin'
										) }
									</ExternalLink>
								</p>
								{ kit.thread.map( ( post, i ) => (
									<Piece
										key={ i }
										label={ sprintf(
											/* translators: 1: post number, 2: number of posts. */
											__(
												'Post %1$d of %2$d',
												'likecoin'
											),
											i + 1,
											kit.thread.length
										) }
										text={ post }
										limit={ THREADS_LIMIT }
									/>
								) ) }
							</>
						);
					}
					if ( tab.name === 'instagram' ) {
						return (
							<>
								<p className="likecoin-share__help">
									{ __(
										'The post from the start, cut at the last sentence that fits, then the link. Add the photo in Instagram.',
										'likecoin'
									) }
								</p>
								<Piece
									label={ __( 'Caption', 'likecoin' ) }
									text={ kit.instagram }
									limit={ INSTAGRAM_LIMIT }
								/>
							</>
						);
					}
					return (
						<>
							<p className="likecoin-share__help">
								{ __(
									'The whole post with no formatting, for a Facebook post or anywhere else that takes plain text.',
									'likecoin'
								) }
							</p>
							<Piece
								label={ __( 'Plain text', 'likecoin' ) }
								text={ kit.plain }
							/>
						</>
					);
				} }
			</TabPanel>
		</>
	);
}

ShareKit.propTypes = {
	title: PropTypes.string.isRequired,
	content: PropTypes.string.isRequired,
	url: PropTypes.string.isRequired,
};

/**
 * Post sidebar panel that opens the share kit.
 *
 * @return {Element|null} Element to render.
 */
function SharePanel() {
	// Read from the global, like the book panel, so this script needs no
	// copy of the post editor package; PHP loads it on post screens only.
	const panel = window.wp?.editor?.PluginDocumentSettingPanel;
	return panel ? <SharePanelContent Panel={ panel } /> : null;
}

/**
 * The panel itself, in an editor that has one.
 *
 * @param {Object}                      props       Component props.
 * @param {import('react').ElementType} props.Panel PluginDocumentSettingPanel component.
 * @return {Element|null} Element to render.
 */
function SharePanelContent( { Panel: PluginDocumentSettingPanel } ) {
	const [ isOpen, setOpen ] = useState( false );
	const { isViewable, isPublished, title, url, content } = useSelect(
		( select ) => {
			const editor = select( 'core/editor' );
			const type = select( 'core' ).getPostType(
				editor.getCurrentPostType()
			);
			return {
				isViewable: !! type?.viewable,
				isPublished: editor.isCurrentPostPublished(),
				title: editor.getEditedPostAttribute( 'title' ) || '',
				url: editor.getPermalink() || '',
				// Only read while the kit is open: serializing on every
				// keystroke would slow the editor down.
				content: isOpen ? editor.getEditedPostContent() : '',
			};
		},
		[ isOpen ]
	);

	if ( ! isViewable ) {
		return null;
	}

	return (
		<PluginDocumentSettingPanel
			name="likecoin-share"
			title={ __( 'Share', 'likecoin' ) }
		>
			<p className="likecoin-share__help">
				{ __(
					'Copy this post for Threads, Instagram and Facebook, word for word.',
					'likecoin'
				) }
			</p>
			<Button variant="secondary" onClick={ () => setOpen( true ) }>
				{ __( 'Open share kit', 'likecoin' ) }
			</Button>
			{ isOpen && (
				<Modal
					title={ __( 'Share this post', 'likecoin' ) }
					size="large"
					onRequestClose={ () => setOpen( false ) }
				>
					{ ! isPublished && (
						<Notice status="warning" isDismissible={ false }>
							{ __(
								'This post is not published yet. The link will work once it is.',
								'likecoin'
							) }
						</Notice>
					) }
					<ShareKit title={ title } content={ content } url={ url } />
				</Modal>
			) }
		</PluginDocumentSettingPanel>
	);
}

SharePanelContent.propTypes = {
	Panel: PropTypes.elementType.isRequired,
};

registerPlugin( 'likecoin-share', { render: SharePanel } );
