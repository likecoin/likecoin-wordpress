<?php
/**
 * LikeCoin Internet Archive Class
 *
 * Handles Internet Archive integration functionality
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
 * LikeCoin Internet Archive Class
 *
 * @since 4.0.0
 */
class LikeCoin_Internet_Archive {

	/**
	 * WP-Cron hook that sends one post to the Internet Archive.
	 *
	 * @since 5.0.0
	 */
	const CRON_HOOK = 'likecoin_internet_archive_save';

	/**
	 * Minimum seconds between two archive requests for the same post.
	 *
	 * @since 5.0.0
	 */
	const THROTTLE_SECONDS = 600;

	/**
	 * Queue a post for archiving when it is published or updated while published
	 *
	 * Runs for every public post type, including pages. The request itself is
	 * sent from WP-Cron so that publishing is not slowed down.
	 *
	 * @since 5.0.0
	 * @param string  $new_status New post status.
	 * @param string  $old_status Old post status.
	 * @param WP_Post $post       Post object.
	 * @return void
	 */
	public static function handle_transition_post_status( $new_status, $old_status, $post ) {
		if ( 'publish' !== $new_status || ! ( $post instanceof WP_Post ) ) {
			return;
		}
		if ( wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) || ! empty( $post->post_password ) ) {
			return;
		}
		if ( ! is_post_type_viewable( $post->post_type ) ) {
			return;
		}
		$info = get_post_meta( $post->ID, LC_IA_INFO, true );
		if ( is_array( $info ) && isset( $info['requested_at'] ) && ( time() - (int) $info['requested_at'] ) < self::THROTTLE_SECONDS ) {
			return;
		}
		if ( wp_next_scheduled( self::CRON_HOOK, array( $post->ID ) ) ) {
			return;
		}
		update_post_meta(
			$post->ID,
			LC_IA_INFO,
			array(
				'status'       => 'pending',
				'requested_at' => time(),
			)
		);
		wp_schedule_single_event( time(), self::CRON_HOOK, array( $post->ID ) );
	}

	/**
	 * Send a post URL to the Internet Archive's Save Page Now API and record the result
	 *
	 * @since 4.0.0
	 * @param int $post_id Post id to be saved to IA.
	 * @return void
	 */
	public static function post_to_internet_archive( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || 'publish' !== get_post_status( $post ) || ! is_post_type_viewable( $post->post_type ) ) {
			return;
		}

		$url      = get_permalink( $post );
		$option   = get_option( LC_PUBLISH_OPTION_NAME );
		$key      = isset( $option[ LC_OPTION_IA_ACCESS_KEY ] ) ? $option[ LC_OPTION_IA_ACCESS_KEY ] : '';
		$secret   = isset( $option[ LC_OPTION_IA_SECRET ] ) ? $option[ LC_OPTION_IA_SECRET ] : '';
		$response = wp_remote_post(
			'https://web.archive.org/save',
			array(
				'timeout'    => 30,
				'user-agent' => 'Web3Press WordPress Plugin ' . LC_PLUGIN_VERSION,
				'headers'    => array(
					'Content-Type'  => 'application/x-www-form-urlencoded',
					'Accept'        => 'application/json',
					'Authorization' => 'LOW ' . $key . ':' . $secret,
				),
				'body'       => array(
					'url'                => $url,
					'skip_first_archive' => '1',
				),
			)
		);

		$info = array(
			'requested_at' => time(),
			'url'          => $url,
		);
		if ( is_wp_error( $response ) ) {
			$info['status']  = 'error';
			$info['message'] = $response->get_error_message();
		} else {
			$code = (int) wp_remote_retrieve_response_code( $response );
			$body = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( 200 === $code && is_array( $body ) && ! empty( $body['job_id'] ) ) {
				$info['status'] = 'success';
				$info['job_id'] = sanitize_text_field( $body['job_id'] );
			} else {
				$info['status']  = 'error';
				$info['message'] = is_array( $body ) && ! empty( $body['message'] )
					? sanitize_text_field( $body['message'] )
					/* translators: %d is an HTTP status code */
					: sprintf( __( 'HTTP %d', 'likecoin' ), $code );
			}
		}
		update_post_meta( $post->ID, LC_IA_INFO, $info );
	}

	/**
	 * Check whether Internet Archive publish options are enabled
	 *
	 * @since 4.0.0
	 * @return bool True if Internet Archive integration is enabled and configured.
	 */
	public static function should_hook_internet_archive_publish() {
		$option = get_option( LC_PUBLISH_OPTION_NAME );
		return isset( $option[ LC_OPTION_IA_ENABLED ] ) && $option[ LC_OPTION_IA_ENABLED ] &&
		isset( $option[ LC_OPTION_IA_ACCESS_KEY ] ) && $option[ LC_OPTION_IA_ACCESS_KEY ] &&
		isset( $option[ LC_OPTION_IA_SECRET ] ) && $option[ LC_OPTION_IA_SECRET ];
	}

	/**
	 * Add an Internet Archive column to the post lists of public post types
	 *
	 * @since 5.0.0
	 * @return void
	 */
	public static function add_admin_columns() {
		foreach ( get_post_types( array( 'public' => true ) ) as $post_type ) {
			if ( 'attachment' === $post_type ) {
				continue;
			}
			add_filter( "manage_{$post_type}_posts_columns", array( __CLASS__, 'add_column' ) );
			add_action( "manage_{$post_type}_posts_custom_column", array( __CLASS__, 'render_column' ), 10, 2 );
		}
	}

	/**
	 * Add the Internet Archive column header
	 *
	 * @since 5.0.0
	 * @param array $columns Existing columns.
	 * @return array Columns.
	 */
	public static function add_column( $columns ) {
		$columns['likecoin_internet_archive'] = __( 'Internet Archive', 'likecoin' );
		return $columns;
	}

	/**
	 * Render the last archive result of a post
	 *
	 * @since 5.0.0
	 * @param string $column  Column name.
	 * @param int    $post_id Post id.
	 * @return void
	 */
	public static function render_column( $column, $post_id ) {
		if ( 'likecoin_internet_archive' !== $column ) {
			return;
		}
		$info = get_post_meta( $post_id, LC_IA_INFO, true );
		if ( ! is_array( $info ) || empty( $info['status'] ) ) {
			echo '&mdash;';
			return;
		}
		$time = empty( $info['requested_at'] ) ? '' : wp_date( get_option( 'date_format' ), (int) $info['requested_at'] );
		switch ( $info['status'] ) {
			case 'success':
				$wayback = 'https://web.archive.org/web/*/' . ( isset( $info['url'] ) ? $info['url'] : get_permalink( $post_id ) );
				printf(
					'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
					esc_url( $wayback ),
					/* translators: %s is a date */
					esc_html( sprintf( __( 'Saved %s', 'likecoin' ), $time ) )
				);
				break;
			case 'pending':
				esc_html_e( 'Queued', 'likecoin' );
				break;
			default:
				$message = isset( $info['message'] ) ? $info['message'] : '';
				printf(
					'<span title="%1$s">%2$s</span>',
					esc_attr( $message ),
					/* translators: %s is a date */
					esc_html( sprintf( __( 'Failed %s', 'likecoin' ), $time ) )
				);
		}
	}

	/**
	 * Setup Internet Archive related post hooks according to configuration
	 *
	 * @since 4.0.0
	 * @return void
	 */
	public static function add_internet_archive_hook() {
		// Always register the cron handler so queued jobs still run, or clear,
		// after the feature is turned off.
		add_action( self::CRON_HOOK, array( __CLASS__, 'run_cron_job' ) );
		if ( self::should_hook_internet_archive_publish() ) {
			add_action( 'transition_post_status', array( __CLASS__, 'handle_transition_post_status' ), 10, 3 );
			add_action( 'admin_init', array( __CLASS__, 'add_admin_columns' ) );
		}
	}

	/**
	 * WP-Cron handler
	 *
	 * @since 5.0.0
	 * @param int $post_id Post id.
	 * @return void
	 */
	public static function run_cron_job( $post_id ) {
		if ( ! self::should_hook_internet_archive_publish() ) {
			$info = get_post_meta( $post_id, LC_IA_INFO, true );
			if ( is_array( $info ) && isset( $info['status'] ) && 'pending' === $info['status'] ) {
				delete_post_meta( $post_id, LC_IA_INFO );
			}
			return;
		}
		self::post_to_internet_archive( $post_id );
	}
}
