<?php
/**
 * Local storage of quote requests in a private custom post type.
 *
 * @package IPF_Quote
 */

namespace IPF_Quote;

defined( 'ABSPATH' ) || exit;

/**
 * CPT registration, persistence, reference numbers and the read-only admin view.
 */
final class Storage {

	public const POST_TYPE = 'ipf_quote';

	/** Stored meta keys (without the "_ipf_" prefix) in display order. */
	private const META_KEYS = array( 'ref', 'lang', 'product', 'variant', 'variant_key', 'pallets', 'wrapping', 'load', 'name', 'company', 'email', 'phone', 'callback', 'page_url', 'consent_at' );

	/**
	 * Registers the private CPT. Visible in the admin, never on the front end or in REST.
	 */
	public static function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => __( 'Ajánlatkérések', 'ipf-quote' ),
					'singular_name' => __( 'Ajánlatkérés', 'ipf-quote' ),
					'menu_name'     => __( 'Ajánlatkérések', 'ipf-quote' ),
					'edit_item'     => __( 'Ajánlatkérés részletei', 'ipf-quote' ),
					'search_items'  => __( 'Keresés az ajánlatkérések között', 'ipf-quote' ),
					'not_found'     => __( 'Még nincs ajánlatkérés.', 'ipf-quote' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'query_var'           => false,
				'rewrite'             => false,
				'menu_icon'           => 'dashicons-clipboard',
				'supports'            => false,
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
			)
		);
	}

	/**
	 * Persists a validated request and returns its reference number.
	 *
	 * @param array<string, string> $data Validated, sanitized values.
	 * @return string|\WP_Error Reference number, e.g. IPF-2026-000042.
	 */
	public static function insert( array $data ): string|\WP_Error {
		$meta = array();
		foreach ( $data as $key => $value ) {
			$meta[ '_ipf_' . $key ] = $value;
		}

		$post_id = wp_insert_post(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => 'private',
				'post_title'  => __( 'Ajánlatkérés', 'ipf-quote' ),
				'meta_input'  => wp_slash( $meta ),
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		$ref = sprintf( 'IPF-%s-%06d', wp_date( 'Y' ), $post_id );
		update_post_meta( $post_id, '_ipf_ref', $ref );
		wp_update_post(
			array(
				'ID'         => $post_id,
				'post_title' => $ref,
			)
		);

		return $ref;
	}

	/**
	 * Admin list columns and the read-only details box.
	 */
	public static function register_admin_hooks(): void {
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( self::class, 'columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( self::class, 'render_column' ), 10, 2 );
		add_action( 'add_meta_boxes_' . self::POST_TYPE, array( self::class, 'add_meta_box' ) );
	}

	/**
	 * @param array<string, string> $columns Default columns.
	 * @return array<string, string>
	 */
	public static function columns( array $columns ): array {
		return array(
			'cb'           => $columns['cb'] ?? '',
			'title'        => __( 'Azonosító', 'ipf-quote' ),
			'ipf_company'  => __( 'Cég', 'ipf-quote' ),
			'ipf_pallets'  => __( 'Raklap / hó', 'ipf-quote' ),
			'ipf_estimate' => __( 'Becsült fólia / hó', 'ipf-quote' ),
			'ipf_wrapping' => __( 'Fóliázás', 'ipf-quote' ),
			'ipf_variant'  => __( 'Kivitel', 'ipf-quote' ),
			'ipf_lang'     => __( 'Nyelv', 'ipf-quote' ),
			'date'         => $columns['date'] ?? __( 'Dátum', 'ipf-quote' ),
		);
	}

	/**
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 */
	public static function render_column( string $column, int $post_id ): void {
		if ( 'ipf_estimate' === $column ) {
			echo esc_html( self::estimate( $post_id )['monthly'] );
			return;
		}
		$map = array(
			'ipf_company'  => 'company',
			'ipf_pallets'  => 'pallets',
			'ipf_wrapping' => 'wrapping',
			'ipf_variant'  => 'variant',
			'ipf_lang'     => 'lang',
		);
		if ( isset( $map[ $column ] ) ) {
			echo esc_html( self::display_value( $map[ $column ], (string) get_post_meta( $post_id, '_ipf_' . $map[ $column ], true ) ) );
		}
	}

	/**
	 * @param \WP_Post $post Current post.
	 */
	public static function add_meta_box( \WP_Post $post ): void {
		unset( $post );
		add_meta_box( 'ipf_quote_details', __( 'Ajánlatkérés adatai', 'ipf-quote' ), array( self::class, 'render_meta_box' ), self::POST_TYPE, 'normal', 'high' );
	}

	/**
	 * @param \WP_Post $post Current post.
	 */
	public static function render_meta_box( \WP_Post $post ): void {
		$labels = array(
			'ref'         => __( 'Azonosító', 'ipf-quote' ),
			'lang'        => __( 'Nyelv', 'ipf-quote' ),
			'product'     => __( 'Termék', 'ipf-quote' ),
			'variant'     => __( 'Kivitel', 'ipf-quote' ),
			'variant_key' => __( 'Kivitel azonosítója', 'ipf-quote' ),
			'pallets'     => __( 'Havi raklapszám', 'ipf-quote' ),
			'wrapping'    => __( 'Fóliázás módja', 'ipf-quote' ),
			'load'        => __( 'Rakomány', 'ipf-quote' ),
			'name'        => __( 'Név', 'ipf-quote' ),
			'company'     => __( 'Cég', 'ipf-quote' ),
			'email'       => __( 'E-mail', 'ipf-quote' ),
			'phone'       => __( 'Telefon', 'ipf-quote' ),
			'callback'    => __( 'Visszahívást igényel', 'ipf-quote' ),
			'page_url'    => __( 'Forrásoldal', 'ipf-quote' ),
			'consent_at'  => __( 'Hozzájárulás időpontja (UTC)', 'ipf-quote' ),
		);

		echo '<table class="widefat striped"><tbody>';
		foreach ( self::META_KEYS as $key ) {
			$value = self::display_value( $key, (string) get_post_meta( $post->ID, '_ipf_' . $key, true ) );
			printf(
				'<tr><th scope="row" style="width:30%%">%s</th><td>%s</td></tr>',
				esc_html( $labels[ $key ] ),
				'' === $value ? '&ndash;' : esc_html( $value )
			);
		}
		echo '</tbody></table>';

		$estimate = self::estimate( $post->ID );
		printf(
			'<h3>%s</h3><table class="widefat striped"><tbody>',
			esc_html__( 'Előkalkuláció az értékesítőnek', 'ipf-quote' )
		);
		foreach (
			array(
				__( 'Becsült fóliaigény / hó', 'ipf-quote' ) => $estimate['monthly'],
				__( 'Becsült fóliaigény / év', 'ipf-quote' ) => $estimate['yearly'],
				__( 'Besorolás', 'ipf-quote' )               => $estimate['tier'],
			) as $label => $value
		) {
			printf( '<tr><th scope="row" style="width:30%%">%s</th><td>%s</td></tr>', esc_html( $label ), esc_html( $value ) );
		}
		printf(
			'</tbody></table><p class="description">%s</p>',
			esc_html__( 'Iparági ökölszabály alapján (gépi előnyújtással 150–250 g, előnyújtás nélkül 350–450 g raklaponként). Tájékoztató érték; a pontos fogyást a tekercs mérése adja.', 'ipf-quote' )
		);
	}

	/**
	 * Film demand estimate for a stored request.
	 *
	 * @param int $post_id Post ID.
	 * @return array{monthly: string, yearly: string, tier: string}
	 */
	private static function estimate( int $post_id ): array {
		return Estimate::summary(
			(string) get_post_meta( $post_id, '_ipf_pallets', true ),
			(string) get_post_meta( $post_id, '_ipf_wrapping', true ),
			(string) get_post_meta( $post_id, '_ipf_load', true )
		);
	}

	/**
	 * Converts stored slugs to readable labels. Returns plain text (escape on output).
	 *
	 * @param string $key   Meta key without prefix.
	 * @param string $value Stored value.
	 */
	private static function display_value( string $key, string $value ): string {
		return match ( $key ) {
			'pallets', 'wrapping', 'load' => '' === $value ? '' : Fields::option_label( $key, $value ),
			'variant'                     => Fields::VARIANT_ANY === $value ? __( 'Nem tudja (javaslatot kér)', 'ipf-quote' ) : $value,
			'callback'                    => '1' === $value ? __( 'Igen', 'ipf-quote' ) : __( 'Nem', 'ipf-quote' ),
			default                       => $value,
		};
	}
}
