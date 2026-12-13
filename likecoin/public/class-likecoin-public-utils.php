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
	 * Turn a Web Monetization wallet address or legacy payment pointer into a URL
	 *
	 * A payment pointer such as $wallet.example.com/alice is shorthand for
	 * https://wallet.example.com/alice, which is the wallet address form the
	 * current Web Monetization link element expects.
	 *
	 * @since 5.0.0
	 * @param string $value Wallet address or payment pointer.
	 * @return string Wallet address URL, or an empty string if it is not valid.
	 */
	public static function normalize_wallet_address( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		if ( '$' === substr( $value, 0, 1 ) ) {
			$value = 'https://' . substr( $value, 1 );
		} elseif ( ! preg_match( '#^https?://#i', $value ) ) {
			$value = 'https://' . $value;
		}
		$value = esc_url_raw( $value, array( 'https' ) );
		return wp_http_validate_url( $value ) ? $value : '';
	}

	/**
	 * Add the Web Monetization link element if a wallet address is set
	 *
	 * @since 4.0.0
	 * @return void
	 */
	public static function add_web_monetization_header() {
		$option = get_option( LC_MONETIZATION_OPTION_NAME );
		if ( empty( $option[ LC_OPTION_SITE_MONETIZATION_PAYMENT_POINTER ] ) ) {
			return;
		}
		$wallet_address = self::normalize_wallet_address( $option[ LC_OPTION_SITE_MONETIZATION_PAYMENT_POINTER ] );
		if ( $wallet_address ) {
			echo '<link rel="monetization" href="' . esc_url( $wallet_address ) . '" />' . "\n";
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
