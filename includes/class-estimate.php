<?php
/**
 * Rough film demand estimate for the sales team (admin only, never shown to the visitor).
 *
 * @package IPF_Quote
 */

namespace IPF_Quote;

defined( 'ABSPATH' ) || exit;

/**
 * Estimates monthly / yearly stretch film demand in kg from the answers, and a lead tier.
 *
 * Assumptions (industry rules of thumb, to be validated by the sales team):
 *  - film per pallet: pre-stretch machine 150–250 g, machine without pre-stretch 350–450 g,
 *    hand wrapping 450–600 g;
 *  - heavier or sharp-edged loads need roughly 25% more film, light loads ~20% less.
 * The estimate is computed at display time, so changing these constants updates every lead.
 */
final class Estimate {

	/** Minimum order quantity of the product page (kg). Small buyers are NOT rejected. */
	public const MIN_ORDER_KG = 100;

	/** Monthly pallets per band: [min, max]; null max = open ended. */
	private const PALLETS = array(
		'under_100' => array( 0, 100 ),
		'100_500'   => array( 100, 500 ),
		'500_2000'  => array( 500, 2000 ),
		'2000_plus' => array( 2000, null ),
	);

	/** Film per pallet in grams: [min, max]. Semi-automatic may or may not have powered pre-stretch. */
	private const GRAMS = array(
		'automatic'      => array( 150, 250 ),
		'semi_automatic' => array( 150, 450 ),
		'manual'         => array( 450, 600 ),
		Fields::UNKNOWN  => array( 150, 600 ),
	);

	/** Multiplier by load type (missing key = 1.0). */
	private const LOAD_FACTOR = array(
		'light'    => 0.8,
		'heavy'    => 1.25,
		'unstable' => 1.25,
	);

	/** Monthly kg from which a lead counts as high volume (lower bound of the estimate). */
	private const LARGE_MONTHLY_KG = 300;

	/**
	 * Monthly demand range in kg, or null when the pallet volume is unknown.
	 *
	 * @param string $pallets  Pallet band slug.
	 * @param string $wrapping Wrapping method slug.
	 * @param string $load     Load type slug (may be empty).
	 * @return array{0: int, 1: int|null}|null
	 */
	public static function monthly_kg( string $pallets, string $wrapping, string $load ): ?array {
		if ( ! isset( self::PALLETS[ $pallets ] ) ) {
			return null;
		}
		[ $p_min, $p_max ] = self::PALLETS[ $pallets ];
		[ $g_min, $g_max ] = self::GRAMS[ $wrapping ] ?? self::GRAMS[ Fields::UNKNOWN ];
		$factor            = self::LOAD_FACTOR[ $load ] ?? 1.0;

		return array(
			self::round_kg( $p_min * $g_min * $factor / 1000 ),
			null === $p_max ? null : self::round_kg( $p_max * $g_max * $factor / 1000 ),
		);
	}

	/**
	 * Admin summary lines: monthly kg, yearly kg, lead tier. Plain text (escape on output).
	 *
	 * @param string $pallets  Pallet band slug.
	 * @param string $wrapping Wrapping method slug.
	 * @param string $load     Load type slug.
	 * @return array{monthly: string, yearly: string, tier: string}
	 */
	public static function summary( string $pallets, string $wrapping, string $load ): array {
		$range = self::monthly_kg( $pallets, $wrapping, $load );
		if ( null === $range ) {
			$na = __( 'Nem becsülhető', 'ipf-quote' );
			return array(
				'monthly' => $na,
				'yearly'  => $na,
				'tier'    => __( 'Visszahívás szükséges – telefonon kérdezze meg a havi raklapszámot.', 'ipf-quote' ),
			);
		}

		[ $min, $max ] = $range;
		$yearly_max    = null === $max ? null : $max * 12;

		if ( null !== $yearly_max && $max < self::MIN_ORDER_KG ) {
			$orders = max( 1, (int) ceil( $yearly_max / self::MIN_ORDER_KG ) );
			/* translators: 1: max orders per year, 2: minimum order in kg */
			$tier = sprintf( __( 'Alkalmi vevő – évente legfeljebb kb. %1$d rendelés (min. %2$d kg); évente egyszer is vásárolhat, ne engedjük el.', 'ipf-quote' ), $orders, self::MIN_ORDER_KG );
		} elseif ( $min >= self::LARGE_MONTHLY_KG ) {
			$tier = __( 'Nagy volumen – kiemelt, gyors kapcsolatfelvétel.', 'ipf-quote' );
		} else {
			$tier = __( 'Rendszeres vevő – havi vagy negyedéves rendelés.', 'ipf-quote' );
		}

		if ( 'manual' === $wrapping ) {
			$tier = __( 'Kézi fóliázás: a kézi sztreccsfólia ajánlata releváns (vagy gép, ha tervezik).', 'ipf-quote' ) . ' ' . $tier;
		}

		return array(
			'monthly' => self::format_range( $min, $max ),
			'yearly'  => self::format_range( $min * 12, $yearly_max ),
			'tier'    => $tier,
		);
	}

	/**
	 * @param int      $min Lower bound (kg).
	 * @param int|null $max Upper bound (kg), null = open ended.
	 */
	private static function format_range( int $min, ?int $max ): string {
		if ( null === $max ) {
			/* translators: %s: kg */
			return sprintf( __( '%s kg felett', 'ipf-quote' ), number_format_i18n( $min ) );
		}
		if ( 0 === $min ) {
			/* translators: %s: kg */
			return sprintf( __( 'legfeljebb %s kg', 'ipf-quote' ), number_format_i18n( $max ) );
		}
		/* translators: 1: min kg, 2: max kg */
		return sprintf( __( '%1$s–%2$s kg', 'ipf-quote' ), number_format_i18n( $min ), number_format_i18n( $max ) );
	}

	/**
	 * Rounds to 5 kg (no false precision).
	 *
	 * @param float $kg Value in kg.
	 */
	private static function round_kg( float $kg ): int {
		return (int) ( round( $kg / 5 ) * 5 );
	}
}
