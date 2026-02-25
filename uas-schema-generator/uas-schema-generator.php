<?php
/**
 * Plugin Name: Advanced Custom Schema Generator
 * Plugin URI: https://github.com/Usamamayo01/Advanced-Custom-Schema-Generator
 * Description: Generate fully customizable JSON-LD schema markup for WordPress posts, pages, and custom post types. Supports Product, FAQ, Article, Review, AggregateRating, ItemList, LocalBusiness, and WebPage schemas.
 * Version: 1.0.0
 * Author: Usama Arshad
 * Author URI: https://github.com/Usamamayo01
 * License: GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: uas-schema-generator
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.4
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Plugin constants.
define( 'UAS_SCHEMA_VERSION', '1.0.0' );
define( 'UAS_SCHEMA_PLUGIN_FILE', __FILE__ );
define( 'UAS_SCHEMA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'UAS_SCHEMA_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'UAS_SCHEMA_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main plugin class (bootstrap).
 */
final class UAS_Schema_Generator {

    /**
     * Singleton instance.
     *
     * @var UAS_Schema_Generator
     */
    private static $instance = null;

    /**
     * Get or create the singleton instance.
     *
     * @return UAS_Schema_Generator
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor – load includes and initialise sub-classes.
     */
    private function __construct() {
        $this->load_includes();
        $this->init();
    }

    /**
     * Require all include files.
     */
    private function load_includes() {
        require_once UAS_SCHEMA_PLUGIN_DIR . 'includes/helpers.php';
        require_once UAS_SCHEMA_PLUGIN_DIR . 'includes/class-schema-builder.php';
        require_once UAS_SCHEMA_PLUGIN_DIR . 'includes/class-schema-output.php';
        require_once UAS_SCHEMA_PLUGIN_DIR . 'includes/class-admin.php';
    }

    /**
     * Instantiate sub-classes and register hooks.
     */
    private function init() {
        // Admin-only functionality.
        if ( is_admin() ) {
            new UAS_Schema_Admin();
        }

        // Frontend schema output.
        new UAS_Schema_Output();

        // Allow Pro / add-on plugins to hook in after core is loaded.
        do_action( 'uas_schema_generator_loaded' );
    }
}

/**
 * Plugin activation hook.
 */
function uas_schema_activate() {
    // Set default options on first activation.
    if ( false === get_option( 'uas_schema_settings' ) ) {
        update_option( 'uas_schema_settings', array(
            'globally_disable' => 0,
            'debug_mode'       => 0,
            'minify_json'      => 0,
        ) );
    }
}
register_activation_hook( __FILE__, 'uas_schema_activate' );

/**
 * Plugin deactivation hook.
 */
function uas_schema_deactivate() {
    // Nothing to clean up on deactivation (settings preserved for re-activation).
    do_action( 'uas_schema_generator_deactivated' );
}
register_deactivation_hook( __FILE__, 'uas_schema_deactivate' );

/**
 * Load plugin text domain for translations.
 */
function uas_schema_load_textdomain() {
    load_plugin_textdomain(
        'uas-schema-generator',
        false,
        dirname( UAS_SCHEMA_PLUGIN_BASENAME ) . '/languages'
    );
}
add_action( 'plugins_loaded', 'uas_schema_load_textdomain' );

// Bootstrap the plugin.
add_action( 'plugins_loaded', array( 'UAS_Schema_Generator', 'get_instance' ) );
