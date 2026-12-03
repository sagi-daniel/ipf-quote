<?php
/**
 * Plugin Name:       IPF Ajánlatkérő
 * Description:       Helyzetalapú ajánlatkérő űrlap termékoldalakra, shortcode-dal: [ipf_ajanlatkeres product="Gépi sztreccsfólia" variants="Natúr,Fekete,Kék"].
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Sági Dániel
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ipf-quote
 *
 * @package IPF_Quote
 */

namespace IPF_Quote;

defined( 'ABSPATH' ) || exit;

define( 'IPF_QUOTE_VERSION', '1.0.0' );
define( 'IPF_QUOTE_FILE', __FILE__ );
define( 'IPF_QUOTE_DIR', plugin_dir_path( __FILE__ ) );
define( 'IPF_QUOTE_URL', plugin_dir_url( __FILE__ ) );

require_once IPF_QUOTE_DIR . 'includes/class-fields.php';
require_once IPF_QUOTE_DIR . 'includes/class-estimate.php';
require_once IPF_QUOTE_DIR . 'includes/class-storage.php';
require_once IPF_QUOTE_DIR . 'includes/class-shortcode.php';
require_once IPF_QUOTE_DIR . 'includes/class-rest.php';
require_once IPF_QUOTE_DIR . 'includes/class-plugin.php';

Plugin::init();
