<?php
/**
 * LikeCoin RESTful View Class
 *
 * Handles REST API endpoints data preparation and processing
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
 * LikeCoin RESTful View Class
 *
 * @since 4.0.0
 */
class LikeCoin_Restful_View {

	/**
	 * Remove access token from publish option for REST API response
	 *
	 * @since 4.0.0
	 * @return array Publish options without sensitive data.
	 */
	public static function get_publish_option_for_restful() {
		$publish_options = get_option( LC_PUBLISH_OPTION_NAME );
		// Don't give access token to frontend, not useful and security risk.
		if ( isset( $publish_options[ LC_OPTION_IA_SECRET ] ) ) {
			unset( $publish_options[ LC_OPTION_IA_SECRET ] );
		}
		return $publish_options;
	}

	/**
	 * Post site publish options data to WordPress database
	 *
	 * @since 4.0.0
	 * @param WP_REST_Request $request Full data about the request.
	 * @return WP_REST_Response REST API response.
	 */
	public static function post_site_publish_options_data( $request ) {
		$publish_options = get_option( LC_PUBLISH_OPTION_NAME );
		$params          = $request->get_json_params();

		if ( ! is_array( $publish_options ) ) {
			$publish_options = array();
		}
		if ( ! is_array( $params ) ) {
			// phpcs:disable WordPress.WP.I18n.NonSingularStringLiteralDomain
			return new WP_Error( 'invalid_parameters', __( 'Invalid parameters provided', LC_PLUGIN_SLUG ), array( 'status' => 400 ) );
			// phpcs:enable WordPress.WP.I18n.NonSingularStringLiteralDomain
		}
		if ( isset( $params['siteInternetArchiveEnabled'] ) ) {
			$publish_options[ LC_OPTION_IA_ENABLED ] = (bool) $params['siteInternetArchiveEnabled'];
		}
		if ( isset( $params['siteInternetArchiveAccessKey'] ) ) {
			$publish_options[ LC_OPTION_IA_ACCESS_KEY ] = sanitize_text_field( $params['siteInternetArchiveAccessKey'] );
		}
		if ( isset( $params['siteInternetArchiveSecret'] ) ) {
			$publish_options[ LC_OPTION_IA_SECRET ] = sanitize_text_field( $params['siteInternetArchiveSecret'] );
		}

		update_option( LC_PUBLISH_OPTION_NAME, $publish_options );
		$return_payload = self::get_publish_option_for_restful();

		$result['code'] = 200;
		$result['data'] = $return_payload;
		return rest_ensure_response( $result );
	}

	/**
	 * Get site publish data from WordPress database
	 *
	 * @since 4.0.0
	 * @return WP_REST_Response REST API response.
	 */
	public static function get_site_publish_data() {
		$return_payload = self::get_publish_option_for_restful();
		// Incl. login and publish data.
		if ( ! $return_payload ) {
			$return_payload = array();
		}
		$result['code'] = 200;
		$result['data'] = $return_payload;
		return rest_ensure_response( $result );
	}

	/**
	 * Post web monetization data to WordPress database
	 *
	 * @since 4.0.0
	 * @param WP_REST_Request $request Full data about the request.
	 * @return WP_REST_Response REST API response.
	 */
	public static function post_web_monetization_data( $request ) {
		$monetization_options = get_option( LC_MONETIZATION_OPTION_NAME );
		$params               = $request->get_json_params();

		// Validate and sanitize input.
		if ( ! is_array( $params ) || ! isset( $params['paymentPointer'] ) ) {
			// phpcs:disable WordPress.WP.I18n.NonSingularStringLiteralDomain
			return new WP_Error( 'invalid_parameters', __( 'Payment pointer is required', LC_PLUGIN_SLUG ), array( 'status' => 400 ) );
			// phpcs:enable WordPress.WP.I18n.NonSingularStringLiteralDomain
		}

		if ( ! is_array( $monetization_options ) ) {
			$monetization_options = array();
		}
		$raw_value      = sanitize_text_field( $params['paymentPointer'] );
		$wallet_address = LikeCoin_Public_Utils::normalize_wallet_address( $raw_value );
		if ( '' !== $raw_value && '' === $wallet_address ) {
			// phpcs:disable WordPress.WP.I18n.NonSingularStringLiteralDomain
			return new WP_Error( 'invalid_wallet_address', __( 'Enter a wallet address such as https://wallet.example.com/alice', LC_PLUGIN_SLUG ), array( 'status' => 400 ) );
			// phpcs:enable WordPress.WP.I18n.NonSingularStringLiteralDomain
		}
		$monetization_options[ LC_OPTION_SITE_MONETIZATION_PAYMENT_POINTER ] = $wallet_address;
		update_option( LC_MONETIZATION_OPTION_NAME, $monetization_options );
		$monetization_options = get_option( LC_MONETIZATION_OPTION_NAME );
		$result['code']       = 200;
		$result['data']       = $monetization_options;
		return rest_ensure_response( $result );
	}

	/**
	 * Get web monetization data from WordPress database
	 *
	 * @since 4.0.0
	 * @return WP_REST_Response REST API response.
	 */
	public static function get_web_monetization_data() {
		$monetization_options = get_option( LC_MONETIZATION_OPTION_NAME );
		if ( ! $monetization_options ) {
			$monetization_options = array();
		}
		$result['code'] = 200;
		$result['data'] = $monetization_options;
		return rest_ensure_response( $result );
	}

	/**
	 * Get 3ook.com options
	 *
	 * @since 5.0.0
	 * @return WP_REST_Response REST API response.
	 */
	public static function get_3ook_data() {
		$result['code'] = 200;
		$result['data'] = LikeCoin_3ook::get_options();
		return rest_ensure_response( $result );
	}

	/**
	 * Save 3ook.com options
	 *
	 * @since 5.0.0
	 * @param WP_REST_Request $request Full data about the request.
	 * @return WP_REST_Response|WP_Error REST API response or error.
	 */
	public static function post_3ook_data( $request ) {
		$params  = $request->get_json_params();
		$options = LikeCoin_3ook::get_options();
		if ( ! is_array( $params ) ) {
			// phpcs:disable WordPress.WP.I18n.NonSingularStringLiteralDomain
			return new WP_Error( 'invalid_parameters', __( 'Invalid parameters provided', LC_PLUGIN_SLUG ), array( 'status' => 400 ) );
			// phpcs:enable WordPress.WP.I18n.NonSingularStringLiteralDomain
		}
		if ( isset( $params['siteHandle'] ) ) {
			$raw_handle = trim( sanitize_text_field( $params['siteHandle'] ) );
			$handle     = LikeCoin_3ook::sanitize_handle( $raw_handle );
			if ( '' !== $raw_handle && '' === $handle ) {
				// phpcs:disable WordPress.WP.I18n.NonSingularStringLiteralDomain
				return new WP_Error( 'invalid_handle', __( 'Enter a 3ook.com handle such as @yourname', LC_PLUGIN_SLUG ), array( 'status' => 400 ) );
				// phpcs:enable WordPress.WP.I18n.NonSingularStringLiteralDomain
			}
			$options[ LC_OPTION_3OOK_SITE_HANDLE ] = $handle;
		}
		if ( isset( $params['referralEnabled'] ) ) {
			$options[ LC_OPTION_3OOK_REFERRAL_ENABLED ] = (bool) $params['referralEnabled'];
		}
		if ( isset( $params['autoBookEnabled'] ) ) {
			$options[ LC_OPTION_3OOK_AUTO_BOOK ] = (bool) $params['autoBookEnabled'];
		}
		update_option( LC_3OOK_OPTION_NAME, $options );
		$result['code'] = 200;
		$result['data'] = LikeCoin_3ook::get_options();
		return rest_ensure_response( $result );
	}
}
