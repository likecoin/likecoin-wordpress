import { __ } from '@wordpress/i18n';
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	Placeholder,
	TextControl,
	TextareaControl,
	ToggleControl,
} from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import PropTypes from 'prop-types';

import { useAuthorBooks, AuthorBookList } from './author-books';

const ADDRESS_PATTERN = /0x[0-9a-fA-F]{40}/;

/**
 * Editor view of the 3ook.com Book block.
 *
 * @param {Object}                  props               Block props.
 * @param {Object}                  props.attributes    Block attributes.
 * @param {(attrs: Object) => void} props.setAttributes Attribute setter.
 * @return {Element} Element to render.
 */
function Edit( { attributes, setAttributes } ) {
	const {
		url,
		title,
		author,
		description,
		coverUrl,
		price,
		showDescription,
	} = attributes;
	const blockProps = useBlockProps();
	const hasBook = ADDRESS_PATTERN.test( url );
	const authorBooks = useAuthorBooks();
	const bookList = (
		<AuthorBookList
			data={ authorBooks }
			selected={ url }
			onSelect={ ( book ) => setAttributes( { url: book.url } ) }
		/>
	);

	const urlControl = (
		<TextControl
			__next40pxDefaultSize
			label={ __( 'Book link on 3ook.com', 'likecoin' ) }
			help={ __(
				'Paste the store link, such as https://3ook.com/store/0x…, or the book’s contract address.',
				'likecoin'
			) }
			value={ url }
			onChange={ ( value ) => setAttributes( { url: value.trim() } ) }
		/>
	);

	return (
		<div { ...blockProps }>
			<InspectorControls>
				<PanelBody title={ __( 'Book', 'likecoin' ) } initialOpen>
					{ urlControl }
					<ToggleControl
						label={ __( 'Show description', 'likecoin' ) }
						checked={ showDescription }
						onChange={ ( value ) =>
							setAttributes( { showDescription: value } )
						}
					/>
				</PanelBody>
				<PanelBody
					title={ __( 'Your books', 'likecoin' ) }
					initialOpen={ ! hasBook }
				>
					{ bookList }
				</PanelBody>
				<PanelBody
					title={ __( 'Override store details', 'likecoin' ) }
					initialOpen={ false }
				>
					<p>
						{ __(
							'Details come from the 3ook.com store page and refresh daily. Fill in a field to replace it.',
							'likecoin'
						) }
					</p>
					<TextControl
						__next40pxDefaultSize
						label={ __( 'Title', 'likecoin' ) }
						value={ title }
						onChange={ ( value ) =>
							setAttributes( { title: value } )
						}
					/>
					<TextControl
						__next40pxDefaultSize
						label={ __( 'Author', 'likecoin' ) }
						value={ author }
						onChange={ ( value ) =>
							setAttributes( { author: value } )
						}
					/>
					<TextareaControl
						label={ __( 'Description', 'likecoin' ) }
						value={ description }
						onChange={ ( value ) =>
							setAttributes( { description: value } )
						}
					/>
					<TextControl
						__next40pxDefaultSize
						label={ __( 'Cover image URL', 'likecoin' ) }
						value={ coverUrl }
						onChange={ ( value ) =>
							setAttributes( { coverUrl: value.trim() } )
						}
					/>
					<TextControl
						__next40pxDefaultSize
						label={ __( 'Price', 'likecoin' ) }
						value={ price }
						onChange={ ( value ) =>
							setAttributes( { price: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			{ hasBook ? (
				<ServerSideRender
					block="likecoin/book-card"
					attributes={ attributes }
				/>
			) : (
				<Placeholder
					icon="book"
					label={ __( '3ook.com Book', 'likecoin' ) }
					instructions={ __(
						'Show a book from 3ook.com. Links include your referral when you set a 3ook.com handle.',
						'likecoin'
					) }
				>
					<div className="likecoin-3ook-book__setup">
						{ bookList }
						{ urlControl }
					</div>
				</Placeholder>
			) }
		</div>
	);
}

Edit.propTypes = {
	attributes: PropTypes.shape( {
		url: PropTypes.string,
		title: PropTypes.string,
		author: PropTypes.string,
		description: PropTypes.string,
		coverUrl: PropTypes.string,
		price: PropTypes.string,
		showDescription: PropTypes.bool,
	} ).isRequired,
	setAttributes: PropTypes.func.isRequired,
};

export default Edit;
