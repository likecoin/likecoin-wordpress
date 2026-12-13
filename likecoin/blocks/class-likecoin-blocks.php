<?php
/**
 * LikeCoin Blocks Class
 *
 * Register Gutenberg blocks for LikeCoin functionality
 *
 * @package   LikeCoin
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * LikeCoin Blocks Class
 *
 * @since 4.0.0
 */
class LikeCoin_Blocks {

	/**
	 * Register Gutenberg blocks
	 *
	 * The 3ook.com Book block is rendered by LikeCoin_3ook. The two Writing NFT blocks are retired. They stay registered as dynamic
	 * blocks that render nothing, so the button.like.co iframes saved in older
	 * posts are no longer output.
	 *
	 * @since 4.0.0
	 * @return void
	 */
	public static function init() {
		$legacy_args = array( 'render_callback' => array( __CLASS__, 'render_retired_block' ) );
		register_block_type( LC_DIR . 'assets/blocks/nft-widget', $legacy_args );
		register_block_type( LC_DIR . 'assets/blocks/nft-collect-button', $legacy_args );
		register_block_type(
			LC_DIR . 'assets/blocks/book-card',
			array( 'render_callback' => array( 'LikeCoin_3ook', 'render_block' ) )
		);
	}

	/**
	 * Render callback for retired blocks
	 *
	 * @since 5.0.0
	 * @return string Always an empty string.
	 */
	public static function render_retired_block() {
		return '';
	}
}
