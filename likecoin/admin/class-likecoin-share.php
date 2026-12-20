<?php
/**
 * LikeCoin Share Class
 *
 * Share panel in the post editor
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
 * Share panel: copy a post for Threads, Instagram and Facebook, word for word.
 *
 * The text is cut in the browser from the post being edited, so nothing is
 * sent anywhere and no account is needed.
 *
 * @since 5.1.0
 */
class LikeCoin_Share {

	/**
	 * Add hooks
	 *
	 * @since 5.1.0
	 * @return void
	 */
	public static function init() {
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue_editor_assets' ) );
	}

	/**
	 * Load the panel's script in the post editor, for post types with a page.
	 *
	 * @since 5.1.0
	 * @return void
	 */
	public static function enqueue_editor_assets() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'post' !== $screen->base || ! is_post_type_viewable( $screen->post_type ) ) {
			return;
		}
		$asset_file = LC_DIR . 'assets/js/share-panel/index.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			return;
		}
		$asset = require $asset_file;
		wp_enqueue_script(
			'likecoin-share',
			LC_URI . 'assets/js/share-panel/index.js',
			array_merge( $asset['dependencies'], array( 'wp-editor' ) ),
			$asset['version'],
			true
		);
		wp_enqueue_style(
			'likecoin-share',
			LC_URI . 'assets/js/share-panel/index.css',
			array( 'wp-components' ),
			$asset['version']
		);
		wp_set_script_translations( 'likecoin-share', 'likecoin' );
	}
}
