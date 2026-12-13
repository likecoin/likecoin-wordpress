<?php
/**
 * LikeCoin Admin Utilities Class
 *
 * Handles various admin utility functions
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
 * LikeCoin Admin Utilities Class
 *
 * @since 4.0.0
 */
class LikeCoin_Admin_Utils {

	/**
	 * Modify plugin action links in the plugins list
	 *
	 * @since 4.0.0
	 * @param array $links Existing action links.
	 * @return array Modified action links.
	 */
	public static function modify_plugin_action_links( $links ) {
		// phpcs:disable WordPress.WP.I18n.NonSingularStringLiteralDomain
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=likecoin' ) ) . '">' . __( 'Settings', 'likecoin' ) . '</a>';
		// phpcs:enable WordPress.WP.I18n.NonSingularStringLiteralDomain
		array_unshift( $links, $settings_link );
		return $links;
	}
}
