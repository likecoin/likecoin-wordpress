import { __ } from '@wordpress/i18n';
import { useSelect, useDispatch } from '@wordpress/data';
import { Button, ToggleControl } from '@wordpress/components';
import PropTypes from 'prop-types';

import { useAuthorBooks, AuthorBookList } from './author-books';

const BOOK_META = '_likecoin_3ook_book';
const DISPLAY_META = '_likecoin_3ook_book_display';

/**
 * Post sidebar panel: show a book at the end of this post, and which one.
 *
 * @return {Element|null} Element to render.
 */
function PostBookPanel() {
	// Read from the global, not imported, so this block's script doesn't load
	// the post editor package on screens without one, like the widgets editor.
	const panel = window.wp?.editor?.PluginDocumentSettingPanel;
	return panel ? <PostBookPanelContent Panel={ panel } /> : null;
}

/**
 * The panel itself, in an editor that has one.
 *
 * @param {Object}                      props       Component props.
 * @param {import('react').ElementType} props.Panel PluginDocumentSettingPanel component.
 * @return {Element|null} Element to render.
 */
function PostBookPanelContent( { Panel: PluginDocumentSettingPanel } ) {
	const { postType, meta } = useSelect( ( select ) => {
		const editor = select( 'core/editor' );
		return {
			postType: editor.getCurrentPostType(),
			meta: editor.getEditedPostAttribute( 'meta' ) || {},
		};
	}, [] );
	const { editPost } = useDispatch( 'core/editor' );
	const data = useAuthorBooks();

	if ( postType !== 'post' || ! ( DISPLAY_META in meta ) ) {
		return null;
	}

	const display = meta[ DISPLAY_META ] || '';
	const siteDefault = !! data.autoBookOnSite;
	const isShown = display === '' ? siteDefault : display === 'show';
	const selected = meta[ BOOK_META ] || '';

	const setShown = ( value ) => {
		// Matching the site setting stores nothing, so the post keeps following it.
		let next = value ? 'show' : 'hide';
		if ( value === siteDefault ) {
			next = '';
		}
		editPost( { meta: { [ DISPLAY_META ]: next } } );
	};

	return (
		<PluginDocumentSettingPanel
			name="likecoin-3ook-book"
			title={ __( '3ook.com Book', 'likecoin' ) }
		>
			<ToggleControl
				label={ __(
					'Show a book at the end of this post',
					'likecoin'
				) }
				help={
					siteDefault
						? __(
								'On for every post in Web3Press settings.',
								'likecoin'
							)
						: __(
								'Off for every post in Web3Press settings.',
								'likecoin'
							)
				}
				checked={ isShown }
				disabled={ data.status === 'loading' }
				onChange={ setShown }
			/>
			{ isShown && (
				<AuthorBookList
					data={ data }
					selected={ selected }
					onSelect={ ( book ) =>
						editPost( { meta: { [ BOOK_META ]: book.address } } )
					}
					before={
						<li>
							<Button
								className="likecoin-3ook-books__item"
								isPressed={ ! selected }
								onClick={ () =>
									editPost( { meta: { [ BOOK_META ]: '' } } )
								}
							>
								<span className="likecoin-3ook-books__title">
									{ __( 'Your latest book', 'likecoin' ) }
								</span>
							</Button>
						</li>
					}
				/>
			) }
			{ isShown && (
				<p className="likecoin-3ook-books__note">
					{ __(
						'Added at the end of the published post, not in the editor. Skipped when the post already has a 3ook.com Book block.',
						'likecoin'
					) }
				</p>
			) }
		</PluginDocumentSettingPanel>
	);
}

PostBookPanelContent.propTypes = {
	Panel: PropTypes.elementType.isRequired,
};

export default PostBookPanel;
