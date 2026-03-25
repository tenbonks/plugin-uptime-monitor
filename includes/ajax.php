<?php
defined( 'ABSPATH' ) || exit;

// ─── Add site ────────────────────────────────────────────────────────────────
add_action( 'wp_ajax_uptime_add_site', function () {
    check_ajax_referer( 'uptime_monitor_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Unauthorised', 403 );

    $url   = isset( $_POST['url'] ) ? sanitize_text_field( wp_unslash( $_POST['url'] ) ) : '';
    $label = isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : '';
    $result = uptime_monitor_add_site( $url, $label );
    if ( is_wp_error( $result ) ) {
        wp_send_json_error( $result->get_error_message() );
    }
    wp_send_json_success( [ 'id' => $result ] );
} );

// ─── Toggle site enabled ─────────────────────────────────────────────────────
add_action( 'wp_ajax_uptime_toggle_site', function () {
    check_ajax_referer( 'uptime_monitor_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Unauthorised', 403 );

    $id      = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
    $enabled = isset( $_POST['enabled'] ) ? (int) $_POST['enabled'] : 0;
    uptime_monitor_update_site( $id, [ 'enabled' => $enabled ] );
    wp_send_json_success();
} );

// ─── Delete site ─────────────────────────────────────────────────────────────
add_action( 'wp_ajax_uptime_delete_site', function () {
    check_ajax_referer( 'uptime_monitor_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Unauthorised', 403 );

    $id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
    uptime_monitor_delete_site( $id );
    wp_send_json_success();
} );

// ─── Manual check (single site) ──────────────────────────────────────────────
add_action( 'wp_ajax_uptime_check_now', function () {
    check_ajax_referer( 'uptime_monitor_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Unauthorised', 403 );

    $id   = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
    $site = uptime_monitor_get_site( $id );
    if ( ! $site ) wp_send_json_error( 'Site not found' );

    $result = uptime_monitor_check_site( $site );
    wp_send_json_success( $result );
} );

// ─── Manual check all ────────────────────────────────────────────────────────
add_action( 'wp_ajax_uptime_check_all', function () {
    check_ajax_referer( 'uptime_monitor_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Unauthorised', 403 );

    uptime_monitor_run_all_checks();
    wp_send_json_success();
} );

// ─── Edit site label ─────────────────────────────────────────────────────────
add_action( 'wp_ajax_uptime_edit_site', function () {
    check_ajax_referer( 'uptime_monitor_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Unauthorised', 403 );

    $id    = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
    $url   = isset( $_POST['url'] ) ? sanitize_text_field( wp_unslash( $_POST['url'] ) ) : '';
    $label = isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : '';
    uptime_monitor_update_site( $id, [ 'url' => $url, 'label' => $label ] );
    wp_send_json_success();
} );

// ─── Save settings ───────────────────────────────────────────────────────────
add_action( 'wp_ajax_uptime_save_settings', function () {
    check_ajax_referer( 'uptime_monitor_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Unauthorised', 403 );

    $settings = [
        'alert_email'    => sanitize_email( wp_unslash( $_POST['alert_email'] ?? '' ) ),
        'from_name'      => sanitize_text_field( wp_unslash( $_POST['from_name'] ?? '' ) ),
        'from_email'     => sanitize_email( wp_unslash( $_POST['from_email'] ?? '' ) ),
        'check_interval' => sanitize_text_field( wp_unslash( $_POST['check_interval'] ?? 'uptime_5min' ) ),
    ];

    update_option( 'uptime_monitor_settings', $settings );
    uptime_monitor_reschedule_cron();
    wp_send_json_success();
} );
