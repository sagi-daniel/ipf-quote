<?php
/**
 * Field definitions, whitelists and server-side validation in one place.
 *
 * @package IPF_Quote
 */

namespace IPF_Quote;

defined( 'ABSPATH' ) || exit;

/**
 * Single source of truth for the quote form fields.
 */
final class Fields {

	/** Value used when the visitor does not pick a specific product variant. */
	public const VARIANT_ANY = 'any';

	/** Option value meaning "I don't know". */
	public const UNKNOWN = 'unknown';

	/**
	 * Business questions (max. 3) with whitelisted options.
	 * Option keys are stable slugs: they are stored and pushed to the dataLayer.
	 *
	 * @return array<string, array{label: string, required: bool, options: array<string, string>, help?: string}> Fields with an optional help text.
	 */
	public static function business(): array {
		return array(
			'pallets'  => array(
				'label'    => __( 'Nagyjából hány raklapot fóliáznak egy hónapban?', 'ipf-quote' ),
				'required' => true,
				'help'     => __( 'Elég egy becslés: napi 5 raklap ≈ havi 100. Kis mennyiségre is szívesen adunk ajánlatot.', 'ipf-quote' ),
				// Band edges: ~5/day (small user), ~25/day (semi-automatic payback), ~100/day (automatic line).
				'options'  => array(
					'under_100'   => __( '100 alatt (napi 5 alatt)', 'ipf-quote' ),
					'100_500'     => __( '100–500 (napi 5–25)', 'ipf-quote' ),
					'500_2000'    => __( '500–2000 (napi 25–100)', 'ipf-quote' ),
					'2000_plus'   => __( '2000 felett (napi 100 felett)', 'ipf-quote' ),
					self::UNKNOWN => __( 'Nem tudom', 'ipf-quote' ),
				),
			),
			'wrapping' => array(
				'label'    => __( 'Hogyan fóliáznak most?', 'ipf-quote' ),
				'required' => true,
				'options'  => array(
					'semi_automatic' => __( 'Félautomata (forgóasztalos) géppel', 'ipf-quote' ),
					'automatic'      => __( 'Automata soros géppel', 'ipf-quote' ),
					self::UNKNOWN    => __( 'Nem tudom', 'ipf-quote' ),
				),
			),
			'load'     => array(
				'label'    => __( 'Milyen a rakomány?', 'ipf-quote' ),
				'required' => false,
				'options'  => array(
					'light'       => __( 'Könnyű (300 kg alatt)', 'ipf-quote' ),
					'medium'      => __( 'Közepes (300–800 kg)', 'ipf-quote' ),
					'heavy'       => __( 'Nehéz (800 kg felett)', 'ipf-quote' ),
					self::UNKNOWN => __( 'Nem tudom', 'ipf-quote' ),
				),
			),
		);
	}

	/**
	 * Contact fields.
	 *
	 * @return array<string, array{label: string, required: bool, type: string, autocomplete: string, maxlength: int}>
	 */
	public static function contact(): array {
		return array(
			'name'    => array(
				'label'        => __( 'Név', 'ipf-quote' ),
				'required'     => true,
				'type'         => 'text',
				'autocomplete' => 'name',
				'maxlength'    => 100,
			),
			'company' => array(
				'label'        => __( 'Cégnév', 'ipf-quote' ),
				'required'     => true,
				'type'         => 'text',
				'autocomplete' => 'organization',
				'maxlength'    => 150,
			),
			'email'   => array(
				'label'        => __( 'E-mail-cím', 'ipf-quote' ),
				'required'     => true,
				'type'         => 'email',
				'autocomplete' => 'email',
				'maxlength'    => 150,
			),
			'phone'   => array(
				'label'        => __( 'Telefonszám', 'ipf-quote' ),
				'required'     => false,
				'type'         => 'tel',
				'autocomplete' => 'tel',
				'maxlength'    => 30,
			),
		);
	}

	/**
	 * Human readable error messages, shared by the server and the client-side pre-check.
	 *
	 * @return array<string, string>
	 */
	public static function messages(): array {
		return array(
			'pallets'       => __( 'Válassza ki a havi raklapszámot – ha nem tudja, a „Nem tudom” is jó.', 'ipf-quote' ),
			'wrapping'      => __( 'Válassza ki, hogyan fóliáznak most – ha nem tudja, a „Nem tudom” is jó.', 'ipf-quote' ),
			'load'          => __( 'Érvénytelen választás.', 'ipf-quote' ),
			'variant'       => __( 'Érvénytelen kivitel.', 'ipf-quote' ),
			'name'          => __( 'Adja meg a nevét.', 'ipf-quote' ),
			'company'       => __( 'Adja meg a cég nevét.', 'ipf-quote' ),
			'email'         => __( 'Adja meg az e-mail-címét.', 'ipf-quote' ),
			'email_invalid' => __( 'Az e-mail-cím formátuma nem megfelelő (pl. nev@ceg.hu).', 'ipf-quote' ),
			'phone_invalid' => __( 'A telefonszám csak számjegyet, szóközt és + ( ) - / jelet tartalmazhat.', 'ipf-quote' ),
			'no_url'        => __( 'Ebben a mezőben ne adjon meg webcímet.', 'ipf-quote' ),
			'too_long'      => __( 'A megadott szöveg túl hosszú.', 'ipf-quote' ),
			'consent'       => __( 'Az ajánlatkéréshez fogadja el az adatkezelési tájékoztatót.', 'ipf-quote' ),
			'summary'       => __( 'Kérjük, javítsa a megjelölt mezőket.', 'ipf-quote' ),
			'context'       => __( 'Az űrlap adatai sérültek. Kérjük, töltse újra az oldalt.', 'ipf-quote' ),
			'nonce'         => __( 'A munkamenet lejárt. Kérjük, töltse újra az oldalt, és küldje el ismét.', 'ipf-quote' ),
			'network'       => __( 'A küldés nem sikerült. Az adatai megmaradtak – kérjük, próbálja újra.', 'ipf-quote' ),
			'thanks'        => __( 'Köszönjük, ajánlatkérését megkaptuk.', 'ipf-quote' ),
		);
	}

	/**
	 * Parses the shortcode `variants` attribute into key => label pairs.
	 * Items are "Label" (key derived from the label) or "key:Label" (stable key across languages).
	 *
	 * @param string $csv E.g. "Natúr,Fekete,Kék" or "natur:Natural,fekete:Black,kek:Blue".
	 * @return array<string, string>
	 */
	public static function parse_variants( string $csv ): array {
		$variants = array();
		foreach ( explode( ',', $csv ) as $item ) {
			$parts = explode( ':', $item, 2 );
			$label = sanitize_text_field( $parts[1] ?? $parts[0] );
			$key   = sanitize_title( isset( $parts[1] ) ? $parts[0] : $label );
			if ( '' !== $key && '' !== $label && self::VARIANT_ANY !== $key ) {
				$variants[ $key ] = $label;
			}
		}
		return array_slice( $variants, 0, 6, true );
	}

	/**
	 * Canonical "key:Label,..." form of parsed variants (signed and sent with the form).
	 *
	 * @param array<string, string> $variants Key => label.
	 */
	public static function variants_to_csv( array $variants ): string {
		$items = array();
		foreach ( $variants as $key => $label ) {
			$items[] = $key . ':' . $label;
		}
		return implode( ',', $items );
	}

	/**
	 * Returns the locale if WordPress has it installed (en_US is built in), otherwise ''.
	 *
	 * @param string $locale Requested locale, e.g. "en_US".
	 */
	public static function valid_locale( string $locale ): string {
		$locale = sanitize_text_field( $locale );
		return in_array( $locale, array_merge( array( 'en_US' ), get_available_languages() ), true ) ? $locale : '';
	}

	/**
	 * Validates untrusted input against the whitelists.
	 *
	 * @param array<string, mixed>  $input    Raw request values.
	 * @param array<string, string> $variants Allowed variants (slug => label).
	 * @return array{data: array<string, string>, errors: array<string, string>}
	 */
	public static function validate( array $input, array $variants ): array {
		$messages = self::messages();
		$data     = array();
		$errors   = array();

		$text = static fn( string $key ): string => isset( $input[ $key ] ) && is_scalar( $input[ $key ] )
			? trim( sanitize_text_field( (string) $input[ $key ] ) )
			: '';

		// Business questions: strict whitelist.
		foreach ( self::business() as $key => $field ) {
			$value = $text( $key );
			if ( '' === $value ) {
				if ( $field['required'] ) {
					$errors[ $key ] = $messages[ $key ];
				}
				$data[ $key ] = '';
				continue;
			}
			if ( ! array_key_exists( $value, $field['options'] ) ) {
				$errors[ $key ] = $field['required'] ? $messages[ $key ] : $messages['load'];
				continue;
			}
			$data[ $key ] = $value;
		}

		// Product variant: only values offered by the signed shortcode context.
		$variant = $text( 'variant' );
		if ( '' === $variant || self::VARIANT_ANY === $variant || empty( $variants ) ) {
			$data['variant'] = empty( $variants ) ? '' : self::VARIANT_ANY;
		} elseif ( array_key_exists( $variant, $variants ) ) {
			$data['variant'] = $variant;
		} else {
			$errors['variant'] = $messages['variant'];
		}

		// Contact fields.
		foreach ( self::contact() as $key => $field ) {
			$value = 'email' === $key ? sanitize_email( $text( $key ) ) : $text( $key );

			if ( '' === $value ) {
				if ( $field['required'] ) {
					$errors[ $key ] = 'email' === $key && '' !== $text( $key ) ? $messages['email_invalid'] : $messages[ $key ];
				}
				$data[ $key ] = '';
				continue;
			}
			if ( mb_strlen( $value ) > $field['maxlength'] ) {
				$errors[ $key ] = $messages['too_long'];
				continue;
			}
			if ( 'email' === $key && ! is_email( $value ) ) {
				$errors[ $key ] = $messages['email_invalid'];
				continue;
			}
			if ( 'phone' === $key && ! preg_match( '/^\+?[0-9 ()\/-]{6,30}$/', $value ) ) {
				$errors[ $key ] = $messages['phone_invalid'];
				continue;
			}
			if ( in_array( $key, array( 'name', 'company' ), true ) && preg_match( '#(https?://|www\.)#i', $value ) ) {
				$errors[ $key ] = $messages['no_url'];
				continue;
			}
			$data[ $key ] = $value;
		}

		// Consent must be exactly "1".
		if ( '1' !== $text( 'consent' ) ) {
			$errors['consent'] = $messages['consent'];
		}

		return array(
			'data'   => $data,
			'errors' => $errors,
		);
	}

	/**
	 * Label for a stored option slug (admin display).
	 *
	 * @param string $field Field key.
	 * @param string $value Stored slug.
	 */
	public static function option_label( string $field, string $value ): string {
		$business = self::business();
		return $business[ $field ]['options'][ $value ] ?? $value;
	}
}
