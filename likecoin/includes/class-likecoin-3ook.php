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
	 * LikeCoin API that turns a 3ook.com handle into the author's wallet.
	 */
	const USER_API_URL = 'https://api.like.co/users/id/';

	/**
	 * LikeCoin indexer that lists the books a wallet has published.
	 */
	const INDEXER_URL = 'https://indexer.v3.like.co/protocol/api/account/';

	/**
	 * Seconds to cache an author's list of books.
	 */
	const AUTHOR_BOOKS_CACHE_TTL = 6 * HOUR_IN_SECONDS;

	/**
	 * Most books read for one author.
	 */
	const MAX_AUTHOR_BOOKS = 100;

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
		add_action( 'init', array( __CLASS__, 'register_post_meta' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );
		add_filter( 'the_content', array( __CLASS__, 'append_book_to_content' ), 20 );
	}

	/**
	 * Register the per-post book settings, editable from the post editor
	 *
	 * @since 5.1.0
	 * @return void
	 */
	public static function register_post_meta() {
		$auth = function ( $allowed, $meta_key, $post_id ) {
			return current_user_can( 'edit_post', $post_id );
		};
		register_post_meta(
			'post',
			LC_POST_3OOK_BOOK,
			array(
				'type'              => 'string',
				'description'       => 'Store link or address of the 3ook.com book shown at the end of the post. Empty means the author\'s latest book.',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => array( __CLASS__, 'parse_book_address' ),
				'auth_callback'     => $auth,
			)
		);
		register_post_meta(
			'post',
			LC_POST_3OOK_BOOK_DISPLAY,
			array(
				'type'              => 'string',
				'description'       => 'Whether to show a 3ook.com book at the end of the post: show, hide, or empty to follow the site setting.',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => array(
					'schema' => array(
						'type' => 'string',
						'enum' => array( '', 'show', 'hide' ),
					),
				),
				'sanitize_callback' => function ( $value ) {
					return in_array( $value, array( 'show', 'hide' ), true ) ? $value : '';
				},
				'auth_callback'     => $auth,
			)
		);
	}

	/**
	 * Register the REST route that lists an author's books for the editor
	 *
	 * @since 5.1.0
	 * @return void
	 */
	public static function register_rest_routes() {
		register_rest_route(
			'likecoin/v1',
			'/3ook/author-books',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_get_author_books' ),
				'permission_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
				'args'                => array(
					'author' => array(
						'type'    => 'integer',
						'default' => 0,
						'minimum' => 0,
					),
				),
			)
		);
	}

	/**
	 * REST callback: the books of a post author, found by their 3ook.com handle
	 *
	 * @since 5.1.0
	 * @param WP_REST_Request $request Request with the author's user id.
	 * @return WP_REST_Response Handle, whether the site handle was used, books and the auto-book setting.
	 */
	public static function rest_get_author_books( $request ) {
		$author_id     = (int) $request['author'];
		$author_handle = $author_id ? self::sanitize_handle( get_user_meta( $author_id, LC_USER_3OOK_HANDLE, true ) ) : '';
		$options       = self::get_options();
		$handle        = $author_handle ? $author_handle : self::sanitize_handle( $options[ LC_OPTION_3OOK_SITE_HANDLE ] );
		$books         = $handle ? self::get_author_books( $handle ) : array();
		return rest_ensure_response(
			array(
				'handle'         => $handle,
				'isSiteHandle'   => $handle && ! $author_handle,
				'books'          => is_wp_error( $books ) ? array() : $books,
				'error'          => is_wp_error( $books ) ? $books->get_error_message() : '',
				'autoBookOnSite' => ! empty( $options[ LC_OPTION_3OOK_AUTO_BOOK ] ),
			)
		);
	}

	/**
	 * Find the wallet that publishes books for a 3ook.com handle, cached
	 *
	 * @since 5.1.0
	 * @param string $handle Handle without the @.
	 * @return string Lowercase 0x wallet address, or an empty string if the handle is unknown.
	 */
	public static function get_handle_wallet( $handle ) {
		$cache_key = 'lc_3ook_wallet_' . md5( $handle );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached['wallet'];
		}
		$response = wp_safe_remote_get(
			self::USER_API_URL . rawurlencode( $handle ) . '/min',
			array(
				'timeout'    => 8,
				'user-agent' => 'Web3Press WordPress Plugin ' . LC_PLUGIN_VERSION,
			)
		);
		$code     = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code && 404 !== $code ) {
			// Network trouble: retry soon rather than remember "no wallet".
			set_transient( $cache_key, array( 'wallet' => '' ), 5 * MINUTE_IN_SECONDS );
			return '';
		}
		$user   = 200 === $code ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
		$wallet = is_array( $user ) && isset( $user['evmWallet'] ) && preg_match( '/^0x[0-9a-fA-F]{40}$/', (string) $user['evmWallet'] )
			? strtolower( $user['evmWallet'] )
			: '';
		set_transient( $cache_key, array( 'wallet' => $wallet ), DAY_IN_SECONDS );
		return $wallet;
	}

	/**
	 * List the books an author has published on 3ook.com, newest first, cached
	 *
	 * @since 5.1.0
	 * @param string $handle 3ook.com handle without the @.
	 * @return array[]|WP_Error Books with address, url, title, author and image; an error if 3ook.com can't be reached.
	 */
	public static function get_author_books( $handle ) {
		$handle = self::sanitize_handle( $handle );
		if ( ! $handle ) {
			return array();
		}
		$cache_key = 'lc_3ook_author_books_' . md5( $handle );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$wallet = self::get_handle_wallet( $handle );
		if ( ! $wallet ) {
			return new WP_Error(
				'likecoin_3ook_unknown_handle',
				/* translators: %s is a 3ook.com handle */
				sprintf( __( 'Could not find @%s on 3ook.com.', 'likecoin' ), $handle )
			);
		}
		$response = wp_safe_remote_get(
			add_query_arg(
				array(
					'pagination.limit'           => self::MAX_AUTHOR_BOOKS,
					'reverse'                    => 'true',
					'contract_level_metadata_eq' => rawurlencode( '@type,Book' ),
				),
				self::INDEXER_URL . $wallet . '/booknfts'
			),
			array(
				'timeout'    => 10,
				'user-agent' => 'Web3Press WordPress Plugin ' . LC_PLUGIN_VERSION,
			)
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return new WP_Error( 'likecoin_3ook_unreachable', __( 'Could not reach 3ook.com. Try again later.', 'likecoin' ) );
		}
		$body  = json_decode( wp_remote_retrieve_body( $response ), true );
		$books = array();
		if ( is_array( $body ) && isset( $body['data'] ) && is_array( $body['data'] ) ) {
			foreach ( $body['data'] as $record ) {
				$address  = self::parse_book_address( isset( $record['address'] ) ? $record['address'] : '' );
				$metadata = isset( $record['metadata'] ) && is_array( $record['metadata'] ) ? $record['metadata'] : array();
				$title    = isset( $metadata['name'] ) ? $metadata['name'] : ( isset( $record['name'] ) ? $record['name'] : '' );
				if ( ! $address || '' === trim( (string) $title ) ) {
					continue;
				}
				$author = isset( $metadata['author'] ) ? $metadata['author'] : '';
				if ( is_array( $author ) ) {
					$author = isset( $author['name'] ) ? $author['name'] : '';
				}
				$books[] = array(
					'address' => $address,
					'url'     => self::get_book_url( $address ),
					'title'   => sanitize_text_field( $title ),
					'author'  => sanitize_text_field( (string) $author ),
					'image'   => self::normalize_image_url( isset( $metadata['image'] ) ? $metadata['image'] : '' ),
				);
			}
		}
		set_transient( $cache_key, $books, self::AUTHOR_BOOKS_CACHE_TTL );
		return $books;
	}

	/**
	 * Turn an ar:// or ipfs:// image address into an https URL
	 *
	 * @since 5.1.0
	 * @param string $uri Image address from the book's metadata.
	 * @return string https URL, or an empty string.
	 */
	public static function normalize_image_url( $uri ) {
		$uri = trim( (string) $uri );
		if ( 0 === strpos( $uri, 'ar://' ) ) {
			$uri = 'https://arweave.net/' . substr( $uri, 5 );
		} elseif ( 0 === strpos( $uri, 'ipfs://' ) ) {
			$uri = 'https://w3s.link/ipfs/' . substr( $uri, 7 );
		}
		return esc_url_raw( $uri, array( 'https' ) );
	}

	/**
	 * Whether a post shows a book at its end, from its own setting or the site's
	 *
	 * @since 5.1.0
	 * @param WP_Post $post Post.
	 * @return bool
	 */
	public static function is_auto_book_shown( $post ) {
		$display = get_post_meta( $post->ID, LC_POST_3OOK_BOOK_DISPLAY, true );
		if ( 'show' === $display ) {
			return true;
		}
		if ( 'hide' === $display ) {
			return false;
		}
		$options = self::get_options();
		return ! empty( $options[ LC_OPTION_3OOK_AUTO_BOOK ] );
	}

	/**
	 * Find the book to show at the end of a post
	 *
	 * The book picked for the post, otherwise the author's latest book.
	 *
	 * @since 5.1.0
	 * @param WP_Post $post Post.
	 * @return string Book address, or an empty string if there is none.
	 */
	public static function get_auto_book_address( $post ) {
		$address = self::parse_book_address( get_post_meta( $post->ID, LC_POST_3OOK_BOOK, true ) );
		if ( $address ) {
			return $address;
		}
		$handle = self::get_referral_handle( $post );
		if ( ! $handle ) {
			// Referrals may be off; the author's handle still says whose books to show.
			$handle = self::sanitize_handle( get_user_meta( (int) $post->post_author, LC_USER_3OOK_HANDLE, true ) );
			if ( ! $handle ) {
				$options = self::get_options();
				$handle  = self::sanitize_handle( $options[ LC_OPTION_3OOK_SITE_HANDLE ] );
			}
		}
		$books = $handle ? self::get_author_books( $handle ) : array();
		return ! is_wp_error( $books ) && ! empty( $books ) ? $books[0]['address'] : '';
	}

	/**
	 * Add the post's book card after the content of single posts
	 *
	 * Skipped when the post already has a 3ook.com Book block, so the book
	 * never shows twice.
	 *
	 * @since 5.1.0
	 * @param string $content Post content.
	 * @return string Content, with the book card added when it applies.
	 */
	public static function append_book_to_content( $content ) {
		$post = get_post();
		// Block themes render the post outside "the loop", so check that this
		// is the post the page is about instead of using in_the_loop().
		if ( ! $post || 'post' !== $post->post_type || ! is_singular( 'post' ) || (int) get_queried_object_id() !== (int) $post->ID ) {
			return $content;
		}
		if ( doing_filter( 'get_the_excerpt' ) || doing_filter( 'wp_trim_excerpt' ) ) {
			return $content;
		}
		if ( ! self::is_auto_book_shown( $post ) || has_block( 'likecoin/book-card', $post ) || has_shortcode( $post->post_content, '3ook_book' ) ) {
			return $content;
		}
		$address = self::get_auto_book_address( $post );
		if ( ! $address ) {
			return $content;
		}
		wp_enqueue_style( 'likecoin-book-card-style' );
		return $content . self::render_book_card( array( 'url' => $address ) );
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
				LC_OPTION_3OOK_AUTO_BOOK        => false,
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

		// Use block supports only while rendering this block. When the card is
		// added to a post or a shortcode inside another block, such as a block
		// theme's Post Content, the wrapper would copy that block's classes and
		// break the layout.
		$rendering_block = class_exists( 'WP_Block_Supports' ) && is_array( WP_Block_Supports::$block_to_render )
			&& isset( WP_Block_Supports::$block_to_render['blockName'] )
			&& 'likecoin/book-card' === WP_Block_Supports::$block_to_render['blockName'];
		$wrapper         = function_exists( 'get_block_wrapper_attributes' ) && $rendering_block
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
