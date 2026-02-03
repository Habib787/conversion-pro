<?php
/**
 * Plugin Name:       Conversion Pro
 * Plugin URI:        https://storelevate.com/
 * Description:       Adds an instant "Buy Now" checkout experience to WooCommerce with Pixel & CAPI tracking.
 * Version:           1.0.6
 * Author:            StorElevate.com
 * Text Domain:       conversion-pro
 */

if ( ! defined( 'WPINC' ) ) die;

// Declare HPOS Compatibility
add_action( 'before_woocommerce_init', function() {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
} );

// Constants
define( 'CVP_VERSION', '1.0.6' );
define( 'CVP_PLUGIN_FILE', __FILE__ );
define( 'CVP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CVP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Activation Check
register_activation_hook( __FILE__, function() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        deactivate_plugins( plugin_basename( __FILE__ ) );
        wp_die( 'Conversion Pro requires WooCommerce to be installed and active.' );
    }
});

// Load Plugin logic
require_once CVP_PLUGIN_DIR . 'includes/class-cvp-loader.php';

function CVP() {
    return CVP_Loader::instance();
}

add_action( 'plugins_loaded', function() {
    if ( class_exists( 'WooCommerce' ) ) {
        CVP();
    }
});
