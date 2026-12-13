<?php
/**
 * LikeCoin Public Utilities Class
 *
 * Handles various public utility functions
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
 * LikeCoin Public Utilities Class
 *
 * @since 4.0.0
 */
class LikeCoin_Public_Utils {

	/**
	 * Add web monetization header if payment pointer is set
	 *
	 * @since 4.0.0
	 * @return void
	 */
	public static function add_web_monetization_header() {
		$option = get_option( LC_MONETIZATION_OPTION_NAME );
		if ( isset( $option[ LC_OPTION_SITE_MONETIZATION_PAYMENT_POINTER ] ) && ! empty( $option[ LC_OPTION_SITE_MONETIZATION_PAYMENT_POINTER ] ) ) {
			echo '<meta name="monetization" content="' . esc_attr( $option[ LC_OPTION_SITE_MONETIZATION_PAYMENT_POINTER ] ) . '">';
		}
	}

	/**
	 * Handle the retired [likecoin] shortcode
	 *
	 * The LikeCoin button was retired in 5.0. The shortcode stays registered so
	 * that posts which still contain it show nothing instead of the raw tag.
	 *
	 * @since 5.0.0
	 * @return string Always an empty string.
	 */
	public static function legacy_shortcode() {
		return '';
	}
}
