<?php
/**
 * [ipf_ajanlatkeres] shortcode: renders the form and enqueues assets only when used.
 *
 * @package IPF_Quote
 */

namespace IPF_Quote;

defined( 'ABSPATH' ) || exit;

/**
 * Shortcode rendering and asset handling.
 */
final class Shortcode {

	public const TAG    = 'ipf_ajanlatkeres';
	public const HANDLE = 'ipf-quote';

	/** Nonce action of the submission endpoint. */
	public const NONCE_ACTION = 'ipf_quote_submit';

	/** Rendered instances on the current page (unique element IDs). */
	private static int $instance = 0;

	/**
	 * Registers the shortcode.
	 */
	public static function register(): void {
		add_shortcode( self::TAG, array( self::class, 'render' ) );
	}

	/**
	 * Registers (not enqueues) the assets; they load only if the shortcode renders.
	 */
	public static function register_assets(): void {
		wp_register_style( self::HANDLE, IPF_QUOTE_URL . 'assets/quote.css', array(), IPF_QUOTE_VERSION );
		wp_register_script(
			self::HANDLE,
			IPF_QUOTE_URL . 'assets/quote.js',
			array(),
			IPF_QUOTE_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Signs the product context so the endpoint can trust the product name and variant whitelist.
	 *
	 * @param string $product  Product name.
	 * @param string $variants Normalised variants CSV.
	 */
	public static function sign( string $product, string $variants ): string {
		return hash_hmac( 'sha256', $product . '|' . $variants, wp_salt( 'auth' ) );
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array<string, string>|string $atts Shortcode attributes.
	 */
	public static function render( $atts ): string {
		$atts = shortcode_atts(
			array(
				'product'  => '',
				'variants' => '',
				'lang'     => '', // Optional override, e.g. "en_US"; default: the page language.
			),
			is_array( $atts ) ? $atts : array(),
			self::TAG
		);

		// Language: the page locale (set by Polylang/WPML), or a valid "lang" override.
		$locale = Fields::valid_locale( (string) $atts['lang'] );
		$locale = '' !== $locale ? $locale : determine_locale();

		return (string) Plugin::with_locale( $locale, static fn() => self::render_form( $atts, $locale ) );
	}

	/**
	 * Builds the form in the already active locale.
	 *
	 * @param array<string, string> $atts   Normalised shortcode attributes.
	 * @param string                $locale Locale of the form, sent back with the submission.
	 */
	private static function render_form( array $atts, string $locale ): string {

		// Without a product attribute the current page (product page) title identifies the product.
		$product = sanitize_text_field( '' !== $atts['product'] ? $atts['product'] : html_entity_decode( wp_strip_all_tags( get_the_title() ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		if ( '' === $product ) {
			$product = __( 'Ismeretlen termék', 'ipf-quote' );
		}
		$variants     = Fields::parse_variants( (string) $atts['variants'] );
		$variants_csv = Fields::variants_to_csv( $variants );

		wp_enqueue_style( self::HANDLE );
		wp_enqueue_script( self::HANDLE );

		++self::$instance;
		$view = array(
			'uid'          => 'ipf-quote-' . self::$instance,
			'anchor'       => 1 === self::$instance ? 'ipf-quote' : 'ipf-quote-' . self::$instance,
			'product'      => $product,
			'variants'     => $variants,
			'variants_csv' => $variants_csv,
			'signature'    => self::sign( $product, $variants_csv ),
			'nonce'        => wp_create_nonce( self::NONCE_ACTION ),
			'locale'       => $locale,
			'config'       => array(
				'endpoint'  => rest_url( Rest::NAMESPACE . Rest::ROUTE ),
				'restNonce' => wp_create_nonce( 'wp_rest' ),
				'messages'  => Fields::messages(),
				'sending'   => __( 'Küldés folyamatban…', 'ipf-quote' ),
				'product'   => $product,
			),
			'privacy_url'  => get_privacy_policy_url(),
			'business'     => Fields::business(),
			'contact'      => Fields::contact(),
		);

		ob_start();
		include IPF_QUOTE_DIR . 'includes/views/form.php';
		return (string) ob_get_clean();
	}
}
