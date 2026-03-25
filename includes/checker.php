<?php
defined( 'ABSPATH' ) || exit;

/**
 * Check a single site and persist the result.
 * Returns an associative array with check details.
 */
function uptime_monitor_check_site( $site ) {
    $url       = $site->url;
    $start     = microtime( true );
    $ch        = curl_init( $url );

    curl_setopt_array( $ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HEADER         => false,
        CURLOPT_NOBODY         => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; UptimeMonitor/2.0; +https://ogdigital.co.uk/)',
    ] );

    $response    = curl_exec( $ch );
    $http_code   = (int) curl_getinfo( $ch, CURLINFO_HTTP_CODE );
    $curl_errno  = curl_errno( $ch );
    $curl_error  = curl_error( $ch );
    $response_ms = (int) round( ( microtime( true ) - $start ) * 1000 );
    curl_close( $ch );

    // Determine failure reason
    $error = '';
    $ok    = false;

    if ( $curl_errno === CURLE_SSL_CACERT || $curl_errno === 60 ) {
        $error = 'SSL certificate error';
    } elseif ( $curl_errno !== 0 ) {
        $error = 'cURL error ' . $curl_errno . ': ' . $curl_error;
    } elseif ( $response !== false && stripos( $response, 'There has been a critical error on this website.' ) !== false ) {
        $error = 'WordPress critical error detected';
    } elseif ( $http_code <= 0 ) {
        $error = 'No response from server';
    } elseif ( $http_code >= 400 ) {
        $error = 'HTTP ' . $http_code . ' error';
    }

    $ok = ( $curl_errno === 0 && $http_code > 0 && $http_code < 400 && empty( $error ) );

    // Persist
    uptime_monitor_save_check( $site->id, $ok, $http_code, $error, $response_ms );

    // Alert if status changed
    $previous_ok = $site->last_status; // null = first ever check (no alert)
    if ( $previous_ok !== null && (int) $previous_ok !== (int) $ok ) {
        uptime_monitor_send_alert( $site, $ok, $http_code, $error );
    }

    return compact( 'ok', 'http_code', 'error', 'response_ms' );
}

/**
 * Run checks for all enabled sites.
 */
function uptime_monitor_run_all_checks() {
    $sites = uptime_monitor_get_sites( true );
    foreach ( $sites as $site ) {
        uptime_monitor_check_site( $site );
    }
}

/**
 * Send an HTML alert email.
 */
function uptime_monitor_send_alert( $site, $ok, $http_code, $error ) {
    $options      = get_option( 'uptime_monitor_settings', [] );
    $alert_email  = ! empty( $options['alert_email'] ) ? $options['alert_email'] : get_option( 'admin_email' );
    $from_name    = ! empty( $options['from_name'] ) ? $options['from_name'] : 'Website Monitor';
    $from_email   = ! empty( $options['from_email'] ) ? $options['from_email'] : 'alerts@' . wp_parse_url( home_url(), PHP_URL_HOST );

    $url          = $site->url;
    $label        = ! empty( $site->label ) ? $site->label : $url;
    $timestamp    = current_time( 'Y-m-d H:i:s' );
    $dashboard    = admin_url( 'admin.php?page=uptime-monitor' );

    if ( $ok ) {
        $subject     = "✅ Back Online: {$label}";
        $status_html = '<span style="color:#28a745;font-weight:bold;">back online</span>';
        $header_bg   = '#28a745';
        $icon        = '✅';
    } else {
        $subject     = "🚨 Down: {$label}";
        $status_html = '<span style="color:#dc3545;font-weight:bold;">DOWN</span>';
        $header_bg   = '#dc3545';
        $icon        = '🚨';
    }

    $error_row = $error
        ? "<tr><td style='font-weight:bold;padding:8px;background:#f9f9f9;border:1px solid #ddd;width:30%'>Error</td><td style='padding:8px;border:1px solid #ddd;color:#dc3545'>" . esc_html( $error ) . "</td></tr>"
        : '';

    $body = "
<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'></head>
<body style='font-family:Arial,sans-serif;margin:0;padding:0;background:#f4f4f4'>
  <table width='100%' cellpadding='0' cellspacing='0' style='max-width:600px;margin:20px auto'>
    <tr>
      <td style='background:{$header_bg};padding:30px;border-radius:8px 8px 0 0'>
        <h1 style='color:#fff;margin:0;font-size:22px'>{$icon} {$label}</h1>
        <p style='color:rgba(255,255,255,0.85);margin:8px 0 0'>is {$status_html}</p>
      </td>
    </tr>
    <tr>
      <td style='background:#fff;padding:24px;border:1px solid #ddd'>
        <table width='100%' cellpadding='0' cellspacing='0'>
          <tr>
            <td style='font-weight:bold;padding:8px;background:#f9f9f9;border:1px solid #ddd;width:30%'>URL</td>
            <td style='padding:8px;border:1px solid #ddd'><a href='{$url}'>{$url}</a></td>
          </tr>
          <tr>
            <td style='font-weight:bold;padding:8px;background:#f9f9f9;border:1px solid #ddd'>HTTP Status</td>
            <td style='padding:8px;border:1px solid #ddd'>{$http_code}</td>
          </tr>
          {$error_row}
          <tr>
            <td style='font-weight:bold;padding:8px;background:#f9f9f9;border:1px solid #ddd'>Timestamp</td>
            <td style='padding:8px;border:1px solid #ddd'>{$timestamp}</td>
          </tr>
        </table>
        <p style='margin:20px 0 0'>
          <a href='{$dashboard}' style='background:#003F2E;color:#fff;padding:10px 22px;border-radius:6px;text-decoration:none;display:inline-block'>View Dashboard</a>
        </p>
      </td>
    </tr>
    <tr>
      <td style='padding:12px;text-align:center;color:#999;font-size:12px'>
        Sent by Uptime Monitor on " . get_bloginfo('name') . "
      </td>
    </tr>
  </table>
</body>
</html>";

    $headers = [
        'Content-Type: text/html; charset=UTF-8',
        "From: {$from_name} <{$from_email}>",
    ];

    wp_mail( $alert_email, $subject, $body, $headers );
}
