<?php
/**
 * LikeCoin options names
 *
 * All the options names DEFINE used by the plugin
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

// Legacy option holding the retired LikeCoin button and Liker ID settings.
// Kept only so that uninstalling the plugin removes it.
define( 'LC_BUTTON_OPTION_NAME', 'lc_plugin_options' );
define( 'LC_PUBLISH_OPTION_NAME', 'lc_publish_options' );
define( 'LC_MONETIZATION_OPTION_NAME', 'lc_monetization_options' );

define( 'LC_IA_INFO', 'lc_internet_archive_info' );

define( 'LC_OPTION_IA_ENABLED', 'lc_internet_archive_enabled' );
define( 'LC_OPTION_IA_ACCESS_KEY', 'lc_internet_archive_access_key' );
define( 'LC_OPTION_IA_SECRET', 'lc_internet_archive_secret' );

define( 'LC_OPTION_SITE_MONETIZATION_PAYMENT_POINTER', 'site_payment_pointer' );

define( 'LC_3OOK_OPTION_NAME', 'lc_3ook_options' );
define( 'LC_OPTION_3OOK_SITE_HANDLE', 'site_handle' );
define( 'LC_OPTION_3OOK_REFERRAL_ENABLED', 'referral_enabled' );
define( 'LC_OPTION_3OOK_AUTO_BOOK', 'auto_book_enabled' );
define( 'LC_USER_3OOK_HANDLE', 'lc_3ook_handle' );
define( 'LC_POST_3OOK_BOOK', '_likecoin_3ook_book' );
define( 'LC_POST_3OOK_BOOK_DISPLAY', '_likecoin_3ook_book_display' );
