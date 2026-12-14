import { __, sprintf } from '@wordpress/i18n';
import { useEffect, useState } from '@wordpress/element';
import { useSelect } from '@wordpress/data';
import apiFetch from '@wordpress/api-fetch';
import { Button, Spinner } from '@wordpress/components';
import PropTypes from 'prop-types';

/**
 * Load the 3ook.com books of the post's author.
 *
 * The author's 3ook.com handle from their profile is used, or the site handle.
 *
 * @return {Object} { status, handle, isSiteHandle, books, error, autoBookOnSite }
 */
export function useAuthorBooks() {
	const authorId = useSelect( ( select ) => {
		const editor = select( 'core/editor' );
		return ( editor && editor.getEditedPostAttribute?.( 'author' ) ) || 0;
	}, [] );
	const [ state, setState ] = useState( { status: 'loading', books: [] } );

	useEffect( () => {
		let cancelled = false;
		setState( { status: 'loading', books: [] } );
		apiFetch( {
			path: `/likecoin/v1/3ook/author-books?author=${ authorId }`,
		} )
			.then( ( response ) => {
				if ( ! cancelled ) {
					setState( { status: 'done', ...response } );
				}
			} )
			.catch( () => {
				if ( ! cancelled ) {
					setState( {
						status: 'done',
						books: [],
						error: __( 'Could not load your books.', 'likecoin' ),
					} );
				}
			} );
		return () => {
			cancelled = true;
		};
	}, [ authorId ] );

	return state;
}

/**
 * The author's 3ook.com books, for picking one.
 *
 * @param {Object}                    props          Component props.
 * @param {Object}                    props.data     Result of useAuthorBooks().
 * @param {string}                    props.selected Store URL or address of the chosen book.
 * @param {(book: Object) => void}    props.onSelect Called with the picked book.
 * @param {import('react').ReactNode} props.before   Extra item shown before the books.
 * @return {Element} Element to render.
 */
export function AuthorBookList( { data, selected, onSelect, before } ) {
	if ( data.status === 'loading' ) {
		return <Spinner />;
	}
	if ( ! data.handle ) {
		return (
			<p className="likecoin-3ook-books__note">
				{ __(
					'Set your 3ook.com handle in your user profile, or the site handle in Web3Press settings, to list your books here.',
					'likecoin'
				) }
			</p>
		);
	}
	if ( data.error ) {
		return <p className="likecoin-3ook-books__note">{ data.error }</p>;
	}
	const selectedAddress = ( selected || '' ).toLowerCase();
	return (
		<div className="likecoin-3ook-books">
			<p className="likecoin-3ook-books__note">
				{ data.isSiteHandle
					? sprintf(
							/* translators: %s is the site's 3ook.com handle */
							__( 'Books by @%s (the site handle)', 'likecoin' ),
							data.handle
						)
					: sprintf(
							/* translators: %s is the author's 3ook.com handle */
							__( 'Books by @%s', 'likecoin' ),
							data.handle
						) }
			</p>
			{ ! data.books.length ? (
				<p className="likecoin-3ook-books__note">
					{ __( 'No books found for this handle.', 'likecoin' ) }
				</p>
			) : (
				<ul className="likecoin-3ook-books__list">
					{ before }
					{ data.books.map( ( book ) => (
						<li key={ book.address }>
							<Button
								className="likecoin-3ook-books__item"
								isPressed={ selectedAddress.includes(
									book.address
								) }
								onClick={ () => onSelect( book ) }
							>
								{ book.image && (
									<img
										src={ book.image }
										alt=""
										loading="lazy"
									/>
								) }
								<span className="likecoin-3ook-books__title">
									{ book.title }
								</span>
							</Button>
						</li>
					) ) }
				</ul>
			) }
		</div>
	);
}

AuthorBookList.propTypes = {
	data: PropTypes.object.isRequired,
	selected: PropTypes.string,
	onSelect: PropTypes.func.isRequired,
	before: PropTypes.node,
};
