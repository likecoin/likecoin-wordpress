<?php
/**
 * LikeCoin Public Class
 *
 * Handles public-facing functionality for the LikeCoin plugin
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
 * LikeCoin Public Class
 *
 * @since 4.0.0
 */
class LikeCoin_Public {

	/**
	 * Constructor
	 *
	 * @since 4.0.0
	 */
	public function __construct() {
		$this->load_dependencies();
	}

	/**
	 * Initialize public functionality
	 *
	 * @since 4.0.0
	 * @return void
	 */
	public function init() {
		$this->define_hooks();
	}

	/**
	 * Load public dependencies
	 *
	 * @since 4.0.0
	 * @return void
	 */
	private function load_dependencies() {
		require_once LC_DIR . 'public/class-likecoin-public-utils.php';
	}

	/**
	 * Define public hooks
	 *
	 * @since 4.0.0
	 * @return void
	 */
	private function define_hooks() {
		add_action( 'wp_head', array( 'LikeCoin_Public_Utils', 'add_web_monetization_header' ) );
		// The LikeCoin button is retired. Keep the shortcode registered so that
		// existing [likecoin] shortcodes render nothing instead of raw text.
		add_shortcode( 'likecoin', array( 'LikeCoin_Public_Utils', 'legacy_shortcode' ) );
	}
}
