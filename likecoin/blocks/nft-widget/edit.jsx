import { __ } from '@wordpress/i18n';
import { useBlockProps } from '@wordpress/block-editor';
import { Notice } from '@wordpress/components';

/**
 * Editor view of a retired LikeCoin block.
 *
 * The LikeCoin embed host is retired, so the block renders nothing on the
 * site. In the editor it shows a notice so authors can remove it.
 *
 * @return {Element} Element to render.
 */
function Edit() {
	const blockProps = useBlockProps();
	return (
		<div { ...blockProps }>
			<Notice status="warning" isDismissible={ false }>
				{ __(
					'This Writing NFT block is retired and no longer shows on your site. You can remove it.',
					'likecoin'
				) }
			</Notice>
		</div>
	);
}

export default Edit;
