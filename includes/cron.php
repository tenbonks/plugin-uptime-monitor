<?php
defined( 'ABSPATH' ) || exit;

add_filter( 'cron_schedules', 'uptime_monitor_add_cron_schedules' );

function uptime_monitor_add_cron_schedules( $schedules ) {
    $schedules['uptime_5min'] = [
        'interval' => 300,
        'display'  => __( 'Every 5 Minutes', 'uptime-monitor' ),
    ];
    $schedules['uptime_15min'] = [
        'interval' => 900,
        'display'  => __( 'Every 15 Minutes', 'uptime-monitor' ),
    ];
    $schedules['uptime_30min'] = [
        'interval' => 1800,
        'display'  => __( 'Every 30 Minutes', 'uptime-monitor' ),
    ];
    return $schedules;
}

function uptime_monitor_schedule_cron() {
    $options  = get_option( 'uptime_monitor_settings', [] );
    $interval = ! empty( $options['check_interval'] ) ? $options['check_interval'] : 'uptime_5min';
    if ( ! wp_next_scheduled( 'uptime_monitor_cron_hook' ) ) {
        wp_schedule_event( time(), $interval, 'uptime_monitor_cron_hook' );
    }
}

function uptime_monitor_clear_cron() {
    $timestamp = wp_next_scheduled( 'uptime_monitor_cron_hook' );
    if ( $timestamp ) {
        wp_unschedule_event( $timestamp, 'uptime_monitor_cron_hook' );
    }
}

function uptime_monitor_reschedule_cron() {
    uptime_monitor_clear_cron();
    uptime_monitor_schedule_cron();
}

add_action( 'uptime_monitor_cron_hook', 'uptime_monitor_run_all_checks' );
