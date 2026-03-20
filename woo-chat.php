<?php
/**
 * Plugin Name: WooCommerce Chat
 * Description: A chat widget for WooCommerce stores that helps customers track their orders through predefined questions.
 * Version: 1.0.0
 * Author: Akis Paneras
 * Text Domain: woo-chat
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 9.0
 * License: GPL2+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// Plugin constants
define( 'WOO_CHAT_VERSION', '1.0.0' );
define( 'WOO_CHAT_FILE', __FILE__ );
define( 'WOO_CHAT_PATH', plugin_dir_path( __FILE__ ) );
define( 'WOO_CHAT_URL', plugin_dir_url( __FILE__ ) );
define( 'WOO_CHAT_BASENAME', plugin_basename( __FILE__ ) );

// Check if WooCommerce is active
if ( ! in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ) ) ) {
    add_action( 'admin_notices', function() {
        ?>
        <div class="notice notice-error">
            <p><?php _e( 'WooCommerce Chat requires WooCommerce to be installed and active.', 'woo-chat' ); ?></p>
        </div>
        <?php
    });
    return;
}

// Declare HPOS compatibility
add_action( 'before_woocommerce_init', function() {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
} );

// Include core classes
require_once WOO_CHAT_PATH . 'includes/class-woo-chat-widget.php';
require_once WOO_CHAT_PATH . 'includes/class-woo-chat-ajax.php';
require_once WOO_CHAT_PATH . 'includes/class-woo-chat-settings.php';

// Initialize plugin
add_action( 'plugins_loaded', function() {
    // Load text domain for translations
    load_plugin_textdomain( 'woo-chat', false, dirname( WOO_CHAT_BASENAME ) . '/languages' );
    
    // Initialize chat widget and AJAX handlers
    new Woo_Chat_Widget();
    new Woo_Chat_Ajax();
    
    // Initialize settings page (admin only)
    if ( is_admin() ) {
        new Woo_Chat_Settings();
    }
});

// Activation hook
register_activation_hook( __FILE__, function() {
    // Check WooCommerce is active
    if ( ! class_exists( 'WooCommerce' ) ) {
        deactivate_plugins( WOO_CHAT_BASENAME );
        wp_die( __( 'This plugin requires WooCommerce to be installed and active.', 'woo-chat' ) );
    }
    
    flush_rewrite_rules();
});
