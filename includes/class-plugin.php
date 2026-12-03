<?php
/**
 * Hook registration.
 *
 * @package IPF_Quote
 */

namespace IPF_Quote;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin components to WordPress hooks. No side effects on load.
 */
final class Plugin {

	/**
	 * Registers all hooks.
	 */
	public static function init(): void {
		add_action( 'init', array( Storage::class, 'register_post_type' ) );
		add_action( 'init', array( Shortcode::class, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( Shortcode::class, 'register_assets' ) );
		add_action( 'rest_api_init', array( Rest::class, 'register_routes' ) );

		if ( is_admin() ) {
			Storage::register_admin_hooks();
		}
	}
}
