<?php
/**
 * LikeCoin RESTful Service Class
 *
 * Handles REST API endpoint registration and utilities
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
 * LikeCoin RESTful Service Class
 *
 * @since 4.0.0
 */
class LikeCoin_Restful {

	/**
	 * Initialize RESTful service endpoints
	 *
	 * @since 4.0.0
	 * @return void
	 */
	public static function init_restful_service() {
		// Publish options endpoints.
		register_rest_route(
			'likecoin/v1',
			'/option/publish',
			array(
				'methods'             => 'GET',
				'callback'            => array( 'LikeCoin_Restful_View', 'get_site_publish_data' ),
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			)
		);

		register_rest_route(
			'likecoin/v1',
			'/option/publish',
			array(
				'methods'             => 'POST',
				'callback'            => array( 'LikeCoin_Restful_View', 'post_site_publish_options_data' ),
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			)
		);

		// Web monetization endpoints.
		register_rest_route(
			'likecoin/v1',
			'/option/web-monetization',
			array(
				'methods'             => 'GET',
				'callback'            => array( 'LikeCoin_Restful_View', 'get_web_monetization_data' ),
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			)
		);

		register_rest_route(
			'likecoin/v1',
			'/option/web-monetization',
			array(
				'methods'             => 'POST',
				'callback'            => array( 'LikeCoin_Restful_View', 'post_web_monetization_data' ),
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			)
		);

		// 3ook.com endpoints.
		register_rest_route(
			'likecoin/v1',
			'/option/3ook',
			array(
				'methods'             => 'GET',
				'callback'            => array( 'LikeCoin_Restful_View', 'get_3ook_data' ),
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			)
		);

		register_rest_route(
			'likecoin/v1',
			'/option/3ook',
			array(
				'methods'             => 'POST',
				'callback'            => array( 'LikeCoin_Restful_View', 'post_3ook_data' ),
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			)
		);
	}

	/**
	 * Hook RESTful service initialization
	 *
	 * @since 4.0.0
	 * @return void
	 */
	public static function hook_restful_hook() {
		add_action( 'rest_api_init', array( __CLASS__, 'init_restful_service' ) );
	}
}
