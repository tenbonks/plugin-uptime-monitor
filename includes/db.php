<?php
defined( 'ABSPATH' ) || exit;

function uptime_monitor_create_tables() {
    global $wpdb;
    $charset = $wpdb->get_charset_collate();

    $sites_table = $wpdb->prefix . 'uptime_sites';
    $checks_table = $wpdb->prefix . 'uptime_checks';

    // dbDelta() requires each CREATE TABLE statement to be passed separately.
    // Passing multiple statements in one string causes the second table to be silently skipped.
    $sql_sites = "CREATE TABLE {$sites_table} (
        id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        url         VARCHAR(500)    NOT NULL,
        label       VARCHAR(255)    NOT NULL DEFAULT '',
        enabled     TINYINT(1)      NOT NULL DEFAULT 1,
        last_status TINYINT(1)      DEFAULT NULL,
        last_http   SMALLINT        DEFAULT NULL,
        last_error  TEXT            DEFAULT NULL,
        last_check  DATETIME        DEFAULT NULL,
        created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY url (url(191))
    ) {$charset};";

    $sql_checks = "CREATE TABLE {$checks_table} (
        id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        site_id     BIGINT UNSIGNED NOT NULL,
        ok          TINYINT(1)      NOT NULL,
        http_code   SMALLINT        DEFAULT NULL,
        error       TEXT            DEFAULT NULL,
        response_ms SMALLINT        DEFAULT NULL,
        checked_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY site_id (site_id),
        KEY checked_at (checked_at)
    ) {$charset};";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql_sites );
    dbDelta( $sql_checks );

    update_option( 'uptime_monitor_db_version', UPTIME_MONITOR_DB_VERSION );
}

/**
 * Migrate existing URLs from the legacy PHP array (if someone runs this on the same server).
 * We seed from a curated list if the DB is empty.
 */
function uptime_monitor_migrate_from_json() {
    global $wpdb;
    $table = $wpdb->prefix . 'uptime_sites';
    $count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
    if ( $count > 0 ) {
        return;
    }

    // Seed with the original URLs from the previous tool
    $seed_urls = [
        'https://www.boxchilli.com/',
        'https://www.oxivityconsulting.com/',
        'https://www.alsoils.co.uk/',
        'https://www.bicestergym.co.uk/',
        'https://www.bicesterhotelgolfandspa.com/',
        'https://bluestarasbestos.co.uk/',
        'https://www.celsiushire.com/',
        'https://csm-training.co.uk/',
        'https://www.documation.co.uk/',
        'https://hanexsolidsurface.co.uk/',
        'https://www.hovertravel.co.uk/',
        'https://www.industrial-computers.com/',
        'https://www.londonbridgehotel.com/',
        'https://orangesolarsystems.co.uk/',
        'https://www.owtons.com/',
        'https://splendidhealthcare.co.uk/',
        'https://uppermeadcare.co.uk/',
        'https://ullswatercare.co.uk/',
        'https://derwentlodgecare.co.uk/',
        'https://www.surreymarbleandgranite.co.uk/',
        'https://www.talentseeker.co.uk/',
        'https://thelighthousevets.com/',
        'https://veteranlocksmiths.co.uk/',
        'https://harnesses.com/',
        'https://alexanderhousecare.com/',
        'https://almondvalleycare.co.uk/',
        'https://amberleycarehome.com/',
        'https://www.beaumontmanorcare.co.uk/',
        'https://www.beechgrovecarehome.com/',
        'https://www.boclaircare.co.uk/',
        'https://bothwellcastle.com/',
        'https://carawayhousecare.co.uk/',
        'https://dalgetybaycare.co.uk/',
        'https://darcyhousecare.co.uk/',
        'https://www.deesidecare.com/',
        'https://www.etivehousecare.com/',
        'https://florynhousecare.co.uk/',
        'https://haddingtoncarehome.co.uk/',
        'https://www.halingparkcare.com/',
        'https://www.harriergrangecare.co.uk/',
        'https://hazelwoodcarehome.com/',
        'https://highwoodcare.co.uk/',
        'https://www.kingsacrecare.co.uk/',
        'https://www.larkviewcare.co.uk/',
        'https://www.longbridgedeverillcare.co.uk/',
        'https://www.manorgrangecare.co.uk/',
        'https://www.mearnsviewcare.co.uk/',
        'https://oakbankcare.co.uk/',
        'https://www.oakdenecare.co.uk/',
        'https://ospreycourtcare.co.uk/',
        'https://penrosecourt.com/',
        'https://potterswayhousecare.co.uk/',
        'https://www.queensviewharbour.com/',
        'https://www.ridgewayrise.com/',
        'https://roseleacourtcare.co.uk/',
        'https://rowanparkcare.co.uk/',
        'https://www.rubislawpark.com/',
        'https://sandmerecare.co.uk/',
        'https://www.springvalecare.com/',
        'https://www.struanlodgecare.com/',
        'https://www.templetoncare.com/',
        'https://theamwellcare.com/',
        'https://www.ashtoncarehome.co.uk/',
        'https://www.thefleetdartmouth.co.uk/',
        'https://www.thehazelwell.com/',
        'https://www.theporterbrookcare.com/',
        'https://trinityhousecare.com/',
        'https://www.tyllandaffcare.com/',
        'https://www.valeriancourtcare.co.uk/',
        'https://www.westertoncarehome.com/',
        'https://www.whitehousecare.co.uk/',
        'https://www.woodlandsaberdeencare.co.uk/',
        'https://yarnleyhousecare.co.uk/',
        'https://baycourtcare.co.uk/',
        'https://checkhousecare.co.uk/',
        'https://thornfieldcarehome.co.uk/',
        'https://silverleighcare.co.uk/',
        'https://angusfieldhousecare.co.uk/',
        'https://benartyviewcare.co.uk/',
        'https://campsieviewcare.co.uk/',
        'https://colintoncare.co.uk/',
        'https://craigieknowescare.co.uk/',
        'https://cumbraelodgecare.co.uk/',
        'https://gilmertoncare.co.uk/',
        'https://guthriehousecare.co.uk/',
        'https://lunardicourtcare.co.uk/',
        'https://stmargaretscare.co.uk/',
        'https://hillsidelodgecare.co.uk/',
        'https://lammermuirhousecare.co.uk/',
        'https://alderbrookcarehome.co.uk/',
        'https://cherrybrookcarehome.co.uk/',
        'https://manorhousestafford.com/',
        'https://maplebrookcarehome.co.uk/',
        'https://deeviewcourtneurocarecentre.co.uk/',
        'https://gilmertonneurocarecentre.co.uk/',
        'https://ashleacourt.com/',
    ];

    foreach ( $seed_urls as $url ) {
        $wpdb->insert( $table, [ 'url' => $url, 'enabled' => 1 ], [ '%s', '%d' ] );
    }
}

// ─── CRUD ────────────────────────────────────────────────────────────────────

function uptime_monitor_get_sites( $enabled_only = false ) {
    global $wpdb;
    $table = $wpdb->prefix . 'uptime_sites';
    $where = $enabled_only ? 'WHERE enabled = 1' : '';
    return $wpdb->get_results( "SELECT * FROM {$table} {$where} ORDER BY url ASC" );
}

function uptime_monitor_get_site( $id ) {
    global $wpdb;
    $table = $wpdb->prefix . 'uptime_sites';
    return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
}

function uptime_monitor_add_site( $url, $label = '' ) {
    global $wpdb;
    $table = $wpdb->prefix . 'uptime_sites';
    $url   = esc_url_raw( trim( $url ) );
    if ( empty( $url ) ) {
        return new WP_Error( 'invalid_url', 'URL is empty.' );
    }
    $exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE url = %s", $url ) );
    if ( $exists ) {
        return new WP_Error( 'duplicate', 'URL already exists.' );
    }
    $wpdb->insert( $table, [ 'url' => $url, 'label' => sanitize_text_field( $label ), 'enabled' => 1 ], [ '%s', '%s', '%d' ] );
    return $wpdb->insert_id;
}

function uptime_monitor_update_site( $id, $data ) {
    global $wpdb;
    $table   = $wpdb->prefix . 'uptime_sites';
    $allowed = [ 'url', 'label', 'enabled' ];
    $clean   = [];
    $formats = [];
    foreach ( $allowed as $key ) {
        if ( ! isset( $data[ $key ] ) ) continue;
        if ( $key === 'url' )     { $clean[$key] = esc_url_raw( $data[$key] ); $formats[] = '%s'; }
        if ( $key === 'label' )   { $clean[$key] = sanitize_text_field( $data[$key] ); $formats[] = '%s'; }
        if ( $key === 'enabled' ) { $clean[$key] = (int) $data[$key]; $formats[] = '%d'; }
    }
    if ( empty( $clean ) ) return false;
    return $wpdb->update( $table, $clean, [ 'id' => $id ], $formats, [ '%d' ] );
}

function uptime_monitor_delete_site( $id ) {
    global $wpdb;
    $sites_table  = $wpdb->prefix . 'uptime_sites';
    $checks_table = $wpdb->prefix . 'uptime_checks';
    $wpdb->delete( $checks_table, [ 'site_id' => $id ], [ '%d' ] );
    return $wpdb->delete( $sites_table, [ 'id' => $id ], [ '%d' ] );
}

function uptime_monitor_save_check( $site_id, $ok, $http_code, $error, $response_ms ) {
    global $wpdb;

    // Save to checks log
    $wpdb->insert(
        $wpdb->prefix . 'uptime_checks',
        [
            'site_id'     => $site_id,
            'ok'          => $ok ? 1 : 0,
            'http_code'   => $http_code,
            'error'       => $error,
            'response_ms' => $response_ms,
            'checked_at'  => current_time( 'mysql' ),
        ],
        [ '%d', '%d', '%d', '%s', '%d', '%s' ]
    );

    // Update site summary row
    $wpdb->update(
        $wpdb->prefix . 'uptime_sites',
        [
            'last_status' => $ok ? 1 : 0,
            'last_http'   => $http_code,
            'last_error'  => $error,
            'last_check'  => current_time( 'mysql' ),
        ],
        [ 'id' => $site_id ],
        [ '%d', '%d', '%s', '%s' ],
        [ '%d' ]
    );

    // Prune old check records – keep last 1000 per site
    $wpdb->query( $wpdb->prepare(
        "DELETE FROM {$wpdb->prefix}uptime_checks
         WHERE site_id = %d
           AND id NOT IN (
               SELECT id FROM (
                   SELECT id FROM {$wpdb->prefix}uptime_checks
                   WHERE site_id = %d
                   ORDER BY checked_at DESC
                   LIMIT 1000
               ) tmp
           )",
        $site_id, $site_id
    ) );
}

function uptime_monitor_get_recent_checks( $site_id, $limit = 30 ) {
    global $wpdb;
    return $wpdb->get_results( $wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}uptime_checks
         WHERE site_id = %d
         ORDER BY checked_at DESC
         LIMIT %d",
        $site_id, $limit
    ) );
}

function uptime_monitor_get_stats( $site_id, $days = 30 ) {
    global $wpdb;
    $since = gmdate( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) );
    $row   = $wpdb->get_row( $wpdb->prepare(
        "SELECT
            COUNT(*) AS total,
            SUM(ok)  AS up_count,
            AVG(response_ms) AS avg_ms,
            MIN(response_ms) AS min_ms,
            MAX(response_ms) AS max_ms
         FROM {$wpdb->prefix}uptime_checks
         WHERE site_id = %d AND checked_at >= %s",
        $site_id, $since
    ) );
    if ( ! $row || ! $row->total ) {
        return [ 'uptime' => null, 'avg_ms' => null, 'min_ms' => null, 'max_ms' => null ];
    }
    return [
        'uptime' => round( ( $row->up_count / $row->total ) * 100, 2 ),
        'avg_ms' => round( $row->avg_ms ),
        'min_ms' => (int) $row->min_ms,
        'max_ms' => (int) $row->max_ms,
    ];
}

function uptime_monitor_get_dashboard_summary() {
    global $wpdb;
    $table = $wpdb->prefix . 'uptime_sites';
    $total   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE enabled = 1" );
    $up      = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE enabled = 1 AND last_status = 1" );
    $down    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE enabled = 1 AND last_status = 0" );
    $unknown = $total - $up - $down;
    return compact( 'total', 'up', 'down', 'unknown' );
}
