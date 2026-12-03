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
		add_action( 'init', array( self::class, 'load_textdomain' ) );
		add_action( 'init', array( Storage::class, 'register_post_type' ) );
		add_action( 'init', array( Shortcode::class, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( Shortcode::class, 'register_assets' ) );
		add_action( 'rest_api_init', array( Rest::class, 'register_routes' ) );

		if ( is_admin() ) {
			Storage::register_admin_hooks();
		}
	}

	/**
	 * Loads translations from the plugin's own languages/ folder (source language: Hungarian).
	 * Registering the custom path lets WordPress reload them on switch_to_locale().
	 */
	public static function load_textdomain(): void {
		load_plugin_textdomain( 'ipf-quote', false, dirname( plugin_basename( IPF_QUOTE_FILE ) ) . '/languages' );
	}

	/**
	 * Runs a callback with this plugin's strings in the given locale.
	 *
	 * Our .mo file is loaded explicitly instead of relying on switch_to_locale() or just-in-time
	 * loading: on the front end Polylang/WPML filter the locale and may unload text domains so
	 * that WordPress does not reload them. Only this plugin's text domain is touched.
	 *
	 * @param string   $locale   Validated locale of the form.
	 * @param callable $callback Work to do in that locale.
	 * @return mixed The callback's result.
	 */
	public static function with_locale( string $locale, callable $callback ): mixed {
		$page_locale = determine_locale();
		if ( $locale === $page_locale ) {
			self::load_translations( $locale );
			return $callback();
		}

		// Force the locale while our strings are built, so that just-in-time loading cannot
		// pull in the page language (e.g. for Hungarian, the source language, there is no file).
		$force = static fn(): string => $locale;
		add_filter( 'pre_determine_locale', $force, PHP_INT_MAX );
		add_filter( 'locale', $force, PHP_INT_MAX );
		self::load_translations( $locale );

		try {
			return $callback();
		} finally {
			remove_filter( 'pre_determine_locale', $force, PHP_INT_MAX );
			remove_filter( 'locale', $force, PHP_INT_MAX );
			self::load_translations( $page_locale );
		}
	}

	/**
	 * Loads this plugin's translations for a locale (or none for the Hungarian source).
	 *
	 * @param string $locale Locale, e.g. "en_US".
	 */
	private static function load_translations( string $locale ): void {
		unload_textdomain( 'ipf-quote', true );
		$mofile = IPF_QUOTE_DIR . 'languages/ipf-quote-' . $locale . '.mo';
		if ( is_readable( $mofile ) ) {
			load_textdomain( 'ipf-quote', $mofile, $locale );
		}
	}
}
