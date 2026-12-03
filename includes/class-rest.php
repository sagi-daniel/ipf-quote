<?php
/**
 * REST endpoint that receives, verifies, validates and stores quote requests.
 *
 * @package IPF_Quote
 */

namespace IPF_Quote;

defined( 'ABSPATH' ) || exit;

/**
 * POST /wp-json/ipf-quote/v1/request
 *
 * Responses:
 *  201 { ref, callback, message }      – stored
 *  200 { ok: true }                    – honeypot hit, silently discarded
 *  403 { code, message }               – missing/invalid nonce
 *  422 { code, message, errors{...} }  – validation failed
 *  500 { code, message }               – storage failed
 */
final class Rest {

	public const NAMESPACE = 'ipf-quote/v1';
	public const ROUTE     = '/request';

	/**
	 * Registers the route.
	 */
	public static function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			self::ROUTE,
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( self::class, 'handle' ),
				// Public form for guests; protected by our own nonce, checked in the callback
				// so that the response can carry a user-friendly message.
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Handles a submission.
	 *
	 * @param \WP_REST_Request $request Incoming request.
	 */
	public static function handle( \WP_REST_Request $request ): \WP_REST_Response {
		// REST requests carry no page language: answer in the form's language (whitelisted).
		$locale = Fields::valid_locale( (string) $request->get_param( 'ipf_locale' ) );
		$locale = '' !== $locale ? $locale : determine_locale();

		return Plugin::with_locale( $locale, static fn() => self::process( $request, $locale ) );
	}

	/**
	 * Verifies, validates and stores a submission in the active locale.
	 *
	 * @param \WP_REST_Request $request Incoming request.
	 * @param string           $locale  Locale of the form.
	 */
	private static function process( \WP_REST_Request $request, string $locale ): \WP_REST_Response {
		$messages = Fields::messages();

		$nonce = (string) $request->get_param( 'ipf_nonce' );
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, Shortcode::NONCE_ACTION ) ) {
			return self::error( 403, 'ipf_quote_invalid_nonce', $messages['nonce'] );
		}

		// Honeypot: pretend success, store nothing, reveal nothing.
		if ( '' !== trim( (string) $request->get_param( 'ipf_website' ) ) ) {
			return new \WP_REST_Response( array( 'ok' => true ), 200 );
		}

		// Product context must match the signature issued at render time.
		$product      = sanitize_text_field( (string) $request->get_param( 'product' ) );
		$variants_csv = Fields::variants_to_csv( Fields::parse_variants( (string) $request->get_param( 'variants' ) ) );
		$signature    = (string) $request->get_param( 'sig' );
		if ( '' === $product || ! hash_equals( Shortcode::sign( $product, $variants_csv ), $signature ) ) {
			return self::error( 422, 'ipf_quote_invalid_context', $messages['context'] );
		}

		$variants = Fields::parse_variants( $variants_csv );
		$result   = Fields::validate( $request->get_params(), $variants );
		if ( ! empty( $result['errors'] ) ) {
			return self::error( 422, 'ipf_quote_invalid', $messages['summary'], $result['errors'] );
		}

		$data     = $result['data'];
		$callback = Fields::UNKNOWN === $data['pallets'] || Fields::UNKNOWN === $data['wrapping'];

		$ref = Storage::insert(
			array(
				'product'     => $product,
				'variant'     => $variants[ $data['variant'] ] ?? $data['variant'],
				'variant_key' => $data['variant'],
				'pallets'     => $data['pallets'],
				'wrapping'    => $data['wrapping'],
				'load'        => $data['load'],
				'name'        => $data['name'],
				'company'     => $data['company'],
				'email'       => $data['email'],
				'phone'       => $data['phone'],
				'callback'    => $callback ? '1' : '0',
				'page_url'    => self::same_site_referer( $request ),
				'consent_at'  => gmdate( 'Y-m-d H:i:s' ),
				'lang'        => $locale,
			)
		);

		if ( is_wp_error( $ref ) ) {
			return self::error( 500, 'ipf_quote_storage_failed', $messages['network'] );
		}

		$message = $callback
			/* translators: %s: reference number */
			? __( 'Köszönjük! Ajánlatkérését %s azonosítóval rögzítettük. Mivel néhány kérdésre „Nem tudom” volt a válasz, szaktanácsadó kollégánk munkaidőben visszahívja, és együtt kiválasztják a megfelelő fóliát.', 'ipf-quote' )
			/* translators: %s: reference number */
			: __( 'Köszönjük! Ajánlatkérését %s azonosítóval rögzítettük. Kollégánk hamarosan felveszi Önnel a kapcsolatot.', 'ipf-quote' );

		return new \WP_REST_Response(
			array(
				'ref'      => $ref,
				'callback' => $callback,
				'message'  => sprintf( $message, $ref ),
			),
			201
		);
	}

	/**
	 * Error response helper. Never echoes raw input back.
	 *
	 * @param int                   $status  HTTP status.
	 * @param string                $code    Machine readable code.
	 * @param string                $message Human readable message.
	 * @param array<string, string> $errors  Field level errors.
	 */
	private static function error( int $status, string $code, string $message, array $errors = array() ): \WP_REST_Response {
		$body = array(
			'code'    => $code,
			'message' => $message,
		);
		if ( $errors ) {
			$body['errors'] = $errors;
		}
		return new \WP_REST_Response( $body, $status );
	}

	/**
	 * Landing page of the request, kept only if it is on this site.
	 *
	 * @param \WP_REST_Request $request Incoming request.
	 */
	private static function same_site_referer( \WP_REST_Request $request ): string {
		$referer = esc_url_raw( (string) $request->get_header( 'referer' ) );
		$host    = wp_parse_url( home_url(), PHP_URL_HOST );
		return ( $referer && wp_parse_url( $referer, PHP_URL_HOST ) === $host ) ? $referer : '';
	}
}
