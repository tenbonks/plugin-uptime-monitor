<?php
/**
 * Plugin Name: Uptime Monitor
 * Plugin URI:  https://ogdigital.co.uk/
 * Description: Monitor website uptime, HTTP status codes, SSL certificates, and WordPress critical errors. Sends email alerts when sites go down or come back online.
 * Version:     2.0.0
 * Author:      OG Digital
 * Author URI:  https://ogdigital.co.uk/
 * License:     GPL-2.0+
 * Text Domain: uptime-monitor
 */

defined( 'ABSPATH' ) || exit;

define( 'UPTIME_MONITOR_VERSION', '2.0.0' );
define( 'UPTIME_MONITOR_DIR', plugin_dir_path( __FILE__ ) );
define( 'UPTIME_MONITOR_URL', plugin_dir_url( __FILE__ ) );
define( 'UPTIME_MONITOR_DB_VERSION', '1' );

// Core includes
require_once UPTIME_MONITOR_DIR . 'includes/db.php';
require_once UPTIME_MONITOR_DIR . 'includes/checker.php';
require_once UPTIME_MONITOR_DIR . 'includes/cron.php';
require_once UPTIME_MONITOR_DIR . 'includes/admin.php';
require_once UPTIME_MONITOR_DIR . 'includes/ajax.php';

register_activation_hook( __FILE__, 'uptime_monitor_activate' );
register_deactivation_hook( __FILE__, 'uptime_monitor_deactivate' );

function uptime_monitor_activate() {
    uptime_monitor_create_tables();
    uptime_monitor_migrate_from_json();
    uptime_monitor_schedule_cron();
}

function uptime_monitor_deactivate() {
    uptime_monitor_clear_cron();
}

// Also run table creation on init if DB version is behind.
// This handles cases where activation ran before includes were loaded,
// or the plugin was updated without re-activation.
add_action( 'init', function () {
    if ( get_option( 'uptime_monitor_db_version' ) !== UPTIME_MONITOR_DB_VERSION ) {
        uptime_monitor_create_tables();
        uptime_monitor_migrate_from_json();
    }
} );
