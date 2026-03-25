<?php
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
    add_menu_page(
        'Uptime Monitor',
        'Uptime Monitor',
        'manage_options',
        'uptime-monitor',
        'uptime_monitor_render_dashboard',
        'dashicons-heart',
        30
    );
    add_submenu_page(
        'uptime-monitor',
        'Dashboard',
        'Dashboard',
        'manage_options',
        'uptime-monitor',
        'uptime_monitor_render_dashboard'
    );
    add_submenu_page(
        'uptime-monitor',
        'Manage Sites',
        'Manage Sites',
        'manage_options',
        'uptime-monitor-sites',
        'uptime_monitor_render_sites'
    );
    add_submenu_page(
        'uptime-monitor',
        'Settings',
        'Settings',
        'manage_options',
        'uptime-monitor-settings',
        'uptime_monitor_render_settings'
    );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
    if ( strpos( $hook, 'uptime-monitor' ) === false ) return;
    wp_enqueue_style(
        'uptime-monitor-admin',
        UPTIME_MONITOR_URL . 'assets/admin.css',
        [],
        UPTIME_MONITOR_VERSION
    );
    wp_enqueue_script(
        'uptime-monitor-admin',
        UPTIME_MONITOR_URL . 'assets/admin.js',
        [ 'jquery' ],
        UPTIME_MONITOR_VERSION,
        true
    );
    wp_localize_script( 'uptime-monitor-admin', 'uptimeMonitor', [
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'uptime_monitor_nonce' ),
    ] );
} );

// ─── Dashboard ────────────────────────────────────────────────────────────────
function uptime_monitor_render_dashboard() {
    $summary   = uptime_monitor_get_dashboard_summary();
    $sites     = uptime_monitor_get_sites( true );
    $next_cron = wp_next_scheduled( 'uptime_monitor_cron_hook' );
    $options   = get_option( 'uptime_monitor_settings', [] );
    ?>
    <div class="wrap upm-wrap">
      <h1 class="upm-page-title">
        <span class="upm-logo">📡</span> Uptime Monitor
        <button class="button upm-check-all-btn" id="upmCheckAll">
          <span class="spinner"></span> Check All Now
        </button>
      </h1>

      <div class="upm-summary-cards">
        <div class="upm-card upm-card--total">
          <div class="upm-card__num"><?= esc_html( $summary['total'] ) ?></div>
          <div class="upm-card__label">Monitored</div>
        </div>
        <div class="upm-card upm-card--up">
          <div class="upm-card__num"><?= esc_html( $summary['up'] ) ?></div>
          <div class="upm-card__label">Online</div>
        </div>
        <div class="upm-card upm-card--down">
          <div class="upm-card__num"><?= esc_html( $summary['down'] ) ?></div>
          <div class="upm-card__label">Down</div>
        </div>
        <div class="upm-card upm-card--unknown">
          <div class="upm-card__num"><?= esc_html( $summary['unknown'] ) ?></div>
          <div class="upm-card__label">Unchecked</div>
        </div>
      </div>

      <?php if ( $summary['down'] > 0 ) : ?>
      <div class="upm-alert-banner">
        ⚠️ <?= (int) $summary['down'] ?> site<?= $summary['down'] > 1 ? 's are' : ' is' ?> currently down.
        <a href="<?= esc_url( admin_url( 'admin.php?page=uptime-monitor-sites' ) ) ?>">View all sites →</a>
      </div>
      <?php endif; ?>

      <div class="upm-section-header">
        <h2>Site Status</h2>
        <small>Next auto-check: <?= $next_cron ? esc_html( human_time_diff( $next_cron ) . ' from now' ) : 'Not scheduled' ?></small>
      </div>

      <table class="upm-table wp-list-table widefat striped" id="upmDashTable">
        <thead>
          <tr>
            <th>Status</th>
            <th>Site</th>
            <th>HTTP</th>
            <th>Resp. Time</th>
            <th>Last Checked</th>
            <th>Error</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ( $sites as $site ) :
            $status_class = $site->last_status === null ? 'unknown' : ( $site->last_status ? 'up' : 'down' );
            $status_label = $site->last_status === null ? '—' : ( $site->last_status ? '✅ Up' : '❌ Down' );
            $label        = ! empty( $site->label ) ? $site->label : parse_url( $site->url, PHP_URL_HOST );
            $resp         = $site->last_check ? ( $site->last_check ? uptime_monitor_last_resp( $site->id ) : '—' ) : '—';
        ?>
          <tr id="upmRow-<?= esc_attr( $site->id ) ?>" class="upm-row upm-row--<?= $status_class ?>">
            <td><span class="upm-badge upm-badge--<?= $status_class ?>"><?= $status_label ?></span></td>
            <td class="upm-url-cell">
              <a href="<?= esc_url( $site->url ) ?>" target="_blank" rel="noopener"><?= esc_html( $label ) ?></a>
              <small class="upm-url-small"><?= esc_html( $site->url ) ?></small>
            </td>
            <td><?= $site->last_http ? esc_html( $site->last_http ) : '—' ?></td>
            <td class="upm-resp" data-id="<?= esc_attr( $site->id ) ?>"><?= $resp ?></td>
            <td><?= $site->last_check ? esc_html( human_time_diff( strtotime( $site->last_check ) ) . ' ago' ) : 'Never' ?></td>
            <td class="upm-error"><?= $site->last_error ? '<span class="upm-error-text">' . esc_html( $site->last_error ) . '</span>' : '' ?></td>
            <td>
              <button class="button button-small upm-check-one" data-id="<?= esc_attr( $site->id ) ?>">
                <span class="spinner"></span>Check
              </button>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php
}

function uptime_monitor_last_resp( $site_id ) {
    $checks = uptime_monitor_get_recent_checks( $site_id, 1 );
    if ( empty( $checks ) ) return '—';
    return $checks[0]->response_ms ? esc_html( $checks[0]->response_ms ) . 'ms' : '—';
}

// ─── Manage Sites ─────────────────────────────────────────────────────────────
function uptime_monitor_render_sites() {
    $sites = uptime_monitor_get_sites();
    ?>
    <div class="wrap upm-wrap">
      <h1 class="upm-page-title"><span class="upm-logo">📡</span> Manage Sites</h1>

      <div class="upm-add-site-box">
        <h2>Add a New Site</h2>
        <div class="upm-add-row">
          <input type="url" id="upmNewUrl" placeholder="https://example.com/" class="regular-text" />
          <input type="text" id="upmNewLabel" placeholder="Label (optional)" class="regular-text" />
          <button class="button button-primary" id="upmAddSite">
            <span class="spinner"></span> Add Site
          </button>
        </div>
        <p id="upmAddError" class="upm-inline-error" style="display:none"></p>
      </div>

      <div class="upm-bulk-bar">
        <span id="upmSiteCount"><?= count( $sites ) ?></span> sites total
        <span class="upm-bulk-sep">|</span>
        <label><input type="checkbox" id="upmToggleAll"> Select all</label>
        <button class="button" id="upmBulkEnable">Enable Selected</button>
        <button class="button" id="upmBulkDisable">Disable Selected</button>
        <button class="button button-link-delete" id="upmBulkDelete">Delete Selected</button>
      </div>

      <table class="upm-table wp-list-table widefat striped" id="upmSitesTable">
        <thead>
          <tr>
            <th class="upm-cb"><input type="checkbox" id="upmCheckAllCb"></th>
            <th>Status</th>
            <th>URL / Label</th>
            <th>Enabled</th>
            <th>Last Check</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="upmSitesTbody">
        <?php foreach ( $sites as $site ) :
            uptime_monitor_render_site_row( $site );
        endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php
}

function uptime_monitor_render_site_row( $site ) {
    $status_class = $site->last_status === null ? 'unknown' : ( $site->last_status ? 'up' : 'down' );
    $status_label = $site->last_status === null ? '—' : ( $site->last_status ? '✅' : '❌' );
    $label        = ! empty( $site->label ) ? $site->label : '';
    $enabled      = (int) $site->enabled;
    ?>
    <tr id="upmSiteRow-<?= esc_attr( $site->id ) ?>" class="upm-site-row<?= $enabled ? '' : ' upm-disabled' ?>">
      <td><input type="checkbox" class="upm-row-cb" value="<?= esc_attr( $site->id ) ?>"></td>
      <td><span class="upm-badge upm-badge--<?= $status_class ?>"><?= $status_label ?></span></td>
      <td class="upm-url-cell">
        <span class="upm-view-mode">
          <a href="<?= esc_url( $site->url ) ?>" target="_blank" rel="noopener"><?= esc_html( $site->url ) ?></a>
          <?php if ( $label ) : ?><small class="upm-label-tag"><?= esc_html( $label ) ?></small><?php endif; ?>
        </span>
        <span class="upm-edit-mode" style="display:none">
          <input type="url" class="upm-edit-url" value="<?= esc_attr( $site->url ) ?>" />
          <input type="text" class="upm-edit-label" placeholder="Label" value="<?= esc_attr( $label ) ?>" />
        </span>
      </td>
      <td>
        <label class="upm-toggle">
          <input type="checkbox" class="upm-enabled-toggle" data-id="<?= esc_attr( $site->id ) ?>" <?= $enabled ? 'checked' : '' ?>>
          <span class="upm-toggle__slider"></span>
        </label>
      </td>
      <td><?= $site->last_check ? esc_html( human_time_diff( strtotime( $site->last_check ) ) . ' ago' ) : 'Never' ?></td>
      <td class="upm-actions">
        <span class="upm-view-mode">
          <button class="button button-small upm-edit-site" data-id="<?= esc_attr( $site->id ) ?>">Edit</button>
          <button class="button button-small button-link-delete upm-delete-site" data-id="<?= esc_attr( $site->id ) ?>">Delete</button>
        </span>
        <span class="upm-edit-mode" style="display:none">
          <button class="button button-primary button-small upm-save-edit" data-id="<?= esc_attr( $site->id ) ?>">Save</button>
          <button class="button button-small upm-cancel-edit">Cancel</button>
        </span>
      </td>
    </tr>
    <?php
}

// ─── Settings ─────────────────────────────────────────────────────────────────
function uptime_monitor_render_settings() {
    $options      = get_option( 'uptime_monitor_settings', [] );
    $alert_email  = $options['alert_email'] ?? get_option( 'admin_email' );
    $from_name    = $options['from_name']   ?? 'Website Monitor';
    $from_email   = $options['from_email']  ?? 'alerts@' . wp_parse_url( home_url(), PHP_URL_HOST );
    $interval     = $options['check_interval'] ?? 'uptime_5min';
    $next_cron    = wp_next_scheduled( 'uptime_monitor_cron_hook' );
    ?>
    <div class="wrap upm-wrap">
      <h1 class="upm-page-title"><span class="upm-logo">📡</span> Settings</h1>

      <div class="upm-settings-box">
        <h2>Alert Settings</h2>
        <table class="form-table">
          <tr>
            <th><label for="upmAlertEmail">Alert Email</label></th>
            <td>
              <input type="email" id="upmAlertEmail" value="<?= esc_attr( $alert_email ) ?>" class="regular-text" />
              <p class="description">Where to send up/down alerts.</p>
            </td>
          </tr>
          <tr>
            <th><label for="upmFromName">From Name</label></th>
            <td><input type="text" id="upmFromName" value="<?= esc_attr( $from_name ) ?>" class="regular-text" /></td>
          </tr>
          <tr>
            <th><label for="upmFromEmail">From Email</label></th>
            <td><input type="email" id="upmFromEmail" value="<?= esc_attr( $from_email ) ?>" class="regular-text" /></td>
          </tr>
        </table>

        <h2>Check Frequency</h2>
        <table class="form-table">
          <tr>
            <th><label for="upmInterval">Check Interval</label></th>
            <td>
              <select id="upmInterval">
                <option value="uptime_5min"  <?= selected( $interval, 'uptime_5min',  false ) ?>>Every 5 minutes</option>
                <option value="uptime_15min" <?= selected( $interval, 'uptime_15min', false ) ?>>Every 15 minutes</option>
                <option value="uptime_30min" <?= selected( $interval, 'uptime_30min', false ) ?>>Every 30 minutes</option>
                <option value="hourly"       <?= selected( $interval, 'hourly',       false ) ?>>Every hour</option>
              </select>
              <p class="description">
                Next scheduled check: <?= $next_cron ? esc_html( gmdate( 'Y-m-d H:i:s', $next_cron ) . ' UTC (' . human_time_diff( $next_cron ) . ')' ) : 'Not scheduled' ?>
              </p>
            </td>
          </tr>
        </table>

        <p class="upm-save-row">
          <button class="button button-primary" id="upmSaveSettings"><span class="spinner"></span> Save Settings</button>
          <span id="upmSettingsSaved" style="display:none;color:#28a745;margin-left:10px">✓ Saved!</span>
        </p>
      </div>
    </div>
    <?php
}
