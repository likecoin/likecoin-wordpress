<?php
/**
 * 3ook.com Integration
 *
 * Book cards, referral links and @handles for 3ook.com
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
 * 3ook.com integration
 *
 * 3ook.com has no public API, so book details come from the Open Graph tags
 * of the book's store page, fetched on the server and cached.
 *
 * @since 5.0.0
 */
class LikeCoin_3ook {

	/**
	 * Base URL of 3ook.com.
	 */
	const BASE_URL = 'https://3ook.com';

	/**
	 * Seconds to cache book details that were fetched successfully.
	 */
	const CACHE_TTL = DAY_IN_SECONDS;

	/**
	 * Seconds to wait before retrying a store page that could not be read.
	 */
	const ERROR_CACHE_TTL = HOUR_IN_SECONDS;

	/**
	 * Register hooks
	 *
	 * @since 5.0.0
	 * @return void
	 */
	public static function init() {
		add_shortcode( '3ook_book', array( __CLASS__, 'shortcode' ) );
		add_action( 'show_user_profile', array( __CLASS__, 'render_user_profile_field' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'render_user_profile_field' ) );
		add_action( 'personal_options_update', array( __CLASS__, 'save_user_profile_field' ) );
		add_action( 'edit_user_profile_update', array( __CLASS__, 'save_user_profile_field' ) );
	}

	/**
	 * Get the 3ook.com options with defaults
	 *
	 * @since 5.0.0
	 * @return array Options.
	 */
	public static function get_options() {
		$option = get_option( LC_3OOK_OPTION_NAME );
		if ( ! is_array( $option ) ) {
			$option = array();
		}
		return array_merge(
			array(
				LC_OPTION_3OOK_SITE_HANDLE      => '',
				LC_OPTION_3OOK_REFERRAL_ENABLED => true,
			),
			$option
		);
	}

	/**
	 * Clean up a 3ook.com handle
	 *
	 * @since 5.0.0
	 * @param string $handle Handle, with or without a leading @.
	 * @return string Handle without the @, or an empty string if it is not valid.
	 */
	public static function sanitize_handle( $handle ) {
		$handle = ltrim( trim( (string) $handle ), '@' );
		return preg_match( '/^[A-Za-z0-9_.-]{1,64}$/', $handle ) ? $handle : '';
	}

	/**
	 * Find the book contract address in a store URL or a bare address
	 *
	 * @since 5.0.0
	 * @param string $input Store URL such as https://3ook.com/store/0x..., or an address.
	 * @return string Lowercase 0x address, or an empty string.
	 */
	public static function parse_book_address( $input ) {
		if ( preg_match( '/0x[0-9a-fA-F]{40}/', (string) $input, $matches ) ) {
			return strtolower( $matches[0] );
		}
		return '';
	}

	/**
	 * Get the handle that earns the referral for links in a post
	 *
	 * The post author's handle is used when set, then the site's handle.
	 *
	 * @since 5.0.0
	 * @param WP_Post|null $post Post the link appears in.
	 * @return string Handle without the @, or an empty string.
	 */
	public static function get_referral_handle( $post = null ) {
		$options = self::get_options();
		if ( empty( $options[ LC_OPTION_3OOK_REFERRAL_ENABLED ] ) ) {
			return '';
		}
		if ( $post instanceof WP_Post ) {
			$author_handle = self::sanitize_handle( get_user_meta( (int) $post->post_author, LC_USER_3OOK_HANDLE, true ) );
			if ( $author_handle ) {
				return $author_handle;
			}
		}
		return self::sanitize_handle( $options[ LC_OPTION_3OOK_SITE_HANDLE ] );
	}

	/**
	 * Build the store URL of a book
	 *
	 * @since 5.0.0
	 * @param string $address Book contract address.
	 * @param string $handle  Referral handle without the @, or an empty string.
	 * @return string Store URL.
	 */
	public static function get_book_url( $address, $handle = '' ) {
		$url = self::BASE_URL . '/store/' . $address;
		if ( $handle ) {
			$url .= '?from=@' . rawurlencode( $handle );
		}
		return $url;
	}

	/**
	 * Get book details from the store page's Open Graph tags, cached
	 *
	 * @since 5.0.0
	 * @param string $address Book contract address.
	 * @return array Book details: title, author, description, image, price, currency. Empty on failure.
	 */
	public static function get_book_metadata( $address ) {
		$cache_key = 'lc_3ook_book_' . $address;
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return empty( $cached['error'] ) ? $cached : array();
		}

		$response = wp_safe_remote_get(
			self::get_book_url( $address ),
			array(
				'timeout'    => 10,
				'user-agent' => 'Web3Press WordPress Plugin ' . LC_PLUGIN_VERSION,
			)
		);
		$metadata = array();
		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$metadata = self::parse_metadata( wp_remote_retrieve_body( $response ) );
		}
		if ( empty( $metadata['title'] ) ) {
			set_transient( $cache_key, array( 'error' => true ), self::ERROR_CACHE_TTL );
			return array();
		}
		set_transient( $cache_key, $metadata, self::CACHE_TTL );
		return $metadata;
	}

	/**
	 * Read book details from the meta tags of a store page
	 *
	 * @since 5.0.0
	 * @param string $html Store page HTML.
	 * @return array Book details.
	 */
	public static function parse_metadata( $html ) {
		$tags = array();
		if ( preg_match_all( '/<meta\s[^>]*>/i', (string) $html, $matches ) ) {
			foreach ( $matches[0] as $tag ) {
				if ( ! preg_match( '/\s(?:property|name)\s*=\s*(["\'])(.*?)\1/i', $tag, $name ) ) {
					continue;
				}
				if ( ! preg_match( '/\scontent\s*=\s*(["\'])(.*?)\1/is', $tag, $content ) ) {
					continue;
				}
				$key = strtolower( $name[2] );
				if ( ! isset( $tags[ $key ] ) ) {
					$tags[ $key ] = html_entity_decode( $content[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
				}
			}
		}
		$get = function ( $keys ) use ( $tags ) {
			foreach ( (array) $keys as $key ) {
				if ( isset( $tags[ $key ] ) && '' !== trim( $tags[ $key ] ) ) {
					return trim( $tags[ $key ] );
				}
			}
			return '';
		};

		$author = $get( 'product:brand' );
		$title  = $get( array( 'og:title', 'twitter:title' ) );
		// Store titles read "Title - Author - E-book"; keep only the title.
		if ( $author && false !== strpos( $title, ' - ' . $author ) ) {
			$title = substr( $title, 0, strpos( $title, ' - ' . $author ) );
		}

		return array(
			'title'       => sanitize_text_field( $title ),
			'author'      => sanitize_text_field( $author ),
			'description' => sanitize_textarea_field( $get( array( 'og:description', 'description' ) ) ),
			'image'       => esc_url_raw( $get( array( 'og:image', 'twitter:image' ) ), array( 'https' ) ),
			'price'       => sanitize_text_field( $get( array( 'product:price:amount', 'og:price:amount' ) ) ),
			'currency'    => sanitize_text_field( $get( array( 'product:price:currency', 'og:price:currency' ) ) ),
		);
	}

	/**
	 * Format a price for display
	 *
	 * @since 5.0.0
	 * @param string $price    Amount.
	 * @param string $currency ISO currency code.
	 * @return string Formatted price.
	 */
	public static function format_price( $price, $currency ) {
		if ( '' === $price ) {
			return '';
		}
		if ( is_numeric( $price ) ) {
			$amount = number_format_i18n( (float) $price, 2 );
			return 'USD' === strtoupper( $currency ) ? 'US$' . $amount : trim( $currency . ' ' . $amount );
		}
		return $price;
	}

	/**
	 * Render a book card
	 *
	 * @since 5.0.0
	 * @param array $attributes Block or shortcode attributes.
	 * @return string Card HTML, or an empty string if the book is unknown.
	 */
	public static function render_book_card( $attributes ) {
		$attributes = wp_parse_args(
			$attributes,
			array(
				'url'             => '',
				'title'           => '',
				'author'          => '',
				'description'     => '',
				'coverUrl'        => '',
				'price'           => '',
				'showDescription' => true,
				'className'       => '',
			)
		);
		$address    = self::parse_book_address( $attributes['url'] );
		if ( ! $address ) {
			return '';
		}
		$metadata = self::get_book_metadata( $address );
		$book     = array(
			'title'       => $attributes['title'] ? $attributes['title'] : ( isset( $metadata['title'] ) ? $metadata['title'] : '' ),
			'author'      => $attributes['author'] ? $attributes['author'] : ( isset( $metadata['author'] ) ? $metadata['author'] : '' ),
			'description' => $attributes['description'] ? $attributes['description'] : ( isset( $metadata['description'] ) ? $metadata['description'] : '' ),
			'image'       => $attributes['coverUrl'] ? $attributes['coverUrl'] : ( isset( $metadata['image'] ) ? $metadata['image'] : '' ),
			'price'       => $attributes['price'] ? $attributes['price'] : self::format_price(
				isset( $metadata['price'] ) ? $metadata['price'] : '',
				isset( $metadata['currency'] ) ? $metadata['currency'] : ''
			),
		);
		$url      = self::get_book_url( $address, self::get_referral_handle( get_post() ) );

		if ( ! $book['title'] ) {
			// The store page could not be read and nothing was filled in: a plain link still works.
			return sprintf(
				'<p class="likecoin-3ook-book likecoin-3ook-book--link"><a href="%1$s" target="_blank" rel="noopener">%2$s</a></p>',
				esc_url( $url ),
				esc_html__( 'View this book on 3ook.com', 'likecoin' )
			);
		}

		$wrapper = function_exists( 'get_block_wrapper_attributes' ) && WP_Block_Supports::$block_to_render
			? get_block_wrapper_attributes( array( 'class' => 'likecoin-3ook-book' ) )
			: 'class="' . esc_attr( trim( 'likecoin-3ook-book ' . $attributes['className'] ) ) . '"';

		$html = '<div ' . $wrapper . '>';
		if ( $book['image'] ) {
			$html .= sprintf(
				'<a class="likecoin-3ook-book__cover" href="%1$s" target="_blank" rel="noopener"><img src="%2$s" alt="%3$s" loading="lazy" /></a>',
				esc_url( $url ),
				esc_url( $book['image'] ),
				/* translators: %s is a book title */
				esc_attr( sprintf( __( 'Cover of %s', 'likecoin' ), $book['title'] ) )
			);
		}
		$html .= '<div class="likecoin-3ook-book__body">';
		$html .= sprintf(
			'<p class="likecoin-3ook-book__title"><a href="%1$s" target="_blank" rel="noopener">%2$s</a></p>',
			esc_url( $url ),
			esc_html( $book['title'] )
		);
		if ( $book['author'] ) {
			$html .= '<p class="likecoin-3ook-book__author">' . esc_html( $book['author'] ) . '</p>';
		}
		if ( $attributes['showDescription'] && $book['description'] ) {
			$html .= '<p class="likecoin-3ook-book__description">' . esc_html( wp_trim_words( $book['description'], 40 ) ) . '</p>';
		}
		$html .= '<p class="likecoin-3ook-book__actions">';
		if ( $book['price'] ) {
			$html .= '<span class="likecoin-3ook-book__price">' . esc_html( $book['price'] ) . '</span> ';
		}
		$html .= sprintf(
			'<a class="likecoin-3ook-book__button wp-element-button" href="%1$s" target="_blank" rel="noopener">%2$s</a>',
			esc_url( $url ),
			esc_html__( 'Get it on 3ook.com', 'likecoin' )
		);
		$html .= '</p></div></div>';
		return $html;
	}

	/**
	 * Block render callback
	 *
	 * @since 5.0.0
	 * @param array $attributes Block attributes.
	 * @return string Card HTML.
	 */
	public static function render_block( $attributes ) {
		return self::render_book_card( $attributes );
	}

	/**
	 * Handle the [3ook_book] shortcode
	 *
	 * Example: [3ook_book url="https://3ook.com/store/0x..."]
	 *
	 * @since 5.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Card HTML.
	 */
	public static function shortcode( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'url'              => '',
				'title'            => '',
				'author'           => '',
				'description'      => '',
				'cover'            => '',
				'price'            => '',
				'show_description' => 'true',
			),
			$atts,
			'3ook_book'
		);
		wp_enqueue_style( 'likecoin-book-card-style' );
		return self::render_book_card(
			array(
				'url'             => $atts['url'],
				'title'           => sanitize_text_field( $atts['title'] ),
				'author'          => sanitize_text_field( $atts['author'] ),
				'description'     => sanitize_text_field( $atts['description'] ),
				'coverUrl'        => esc_url_raw( $atts['cover'] ),
				'price'           => sanitize_text_field( $atts['price'] ),
				'showDescription' => ! in_array( strtolower( $atts['show_description'] ), array( 'false', '0', 'no' ), true ),
			)
		);
	}

	/**
	 * Show the 3ook.com handle field on the user profile screen
	 *
	 * @since 5.0.0
	 * @param WP_User $user User being edited.
	 * @return void
	 */
	public static function render_user_profile_field( $user ) {
		if ( ! user_can( $user, 'edit_posts' ) ) {
			return;
		}
		$handle = self::sanitize_handle( get_user_meta( $user->ID, LC_USER_3OOK_HANDLE, true ) );
		?>
		<h2><?php esc_html_e( '3ook.com', 'likecoin' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th><label for="likecoin_3ook_handle"><?php esc_html_e( '3ook.com handle', 'likecoin' ); ?></label></th>
				<td>
					<?php wp_nonce_field( 'likecoin_3ook_handle', 'likecoin_3ook_handle_nonce' ); ?>
					<input type="text" name="likecoin_3ook_handle" id="likecoin_3ook_handle" class="regular-text" placeholder="@yourname" value="<?php echo esc_attr( $handle ? '@' . $handle : '' ); ?>" />
					<p class="description"><?php esc_html_e( 'Your @handle on 3ook.com. 3ook.com links in your posts earn referral commission for this handle.', 'likecoin' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save the 3ook.com handle from the user profile screen
	 *
	 * @since 5.0.0
	 * @param int $user_id User id.
	 * @return void
	 */
	public static function save_user_profile_field( $user_id ) {
		if ( ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}
		if ( ! isset( $_POST['likecoin_3ook_handle_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['likecoin_3ook_handle_nonce'] ), 'likecoin_3ook_handle' ) ) {
			return;
		}
		if ( ! isset( $_POST['likecoin_3ook_handle'] ) ) {
			return;
		}
		$handle = self::sanitize_handle( sanitize_text_field( wp_unslash( $_POST['likecoin_3ook_handle'] ) ) );
		if ( $handle ) {
			update_user_meta( $user_id, LC_USER_3OOK_HANDLE, $handle );
		} else {
			delete_user_meta( $user_id, LC_USER_3OOK_HANDLE );
		}
	}
}
