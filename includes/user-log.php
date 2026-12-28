<?php
/**
 * WP Audio Reader - User Log
 *
 * Version: 4.2
 * Source: https://www.tavir.hu/wp-audio-reader
 * Author: TavIR (Robert Cseh)
 * Date: 2026-07-03
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WP_AUDIO_READER_USER_LOG_SETTINGS_OPTION', 'wp_audio_reader_user_log_settings' );

define( 'WP_AUDIO_READER_USER_LOG_DEFAULT_LEVEL', 'INFO' );

define( 'WP_AUDIO_READER_USER_LOG_EVENT_ACTION', 'wp_audio_reader_user_event' );

function wp_audio_reader_get_default_user_log_settings() {
    return array(
        'enabled'          => 1,
        'directory'        => wp_audio_reader_get_default_log_directory(),
        'max_size_mb'      => 5,
        'retention_months' => 2,
        'anonymize_ip'     => 1,
        'log_level'        => WP_AUDIO_READER_USER_LOG_DEFAULT_LEVEL,
        'email_alert'      => 1,
        'error_threshold'  => 10,
    );
}

function wp_audio_reader_get_user_log_settings() {
    $stored   = get_option( WP_AUDIO_READER_USER_LOG_SETTINGS_OPTION, array() );
    $defaults = wp_audio_reader_get_default_user_log_settings();

    $settings = is_array( $stored ) ? wp_parse_args( $stored, $defaults ) : $defaults;
    $settings['enabled']      = ! empty( $settings['enabled'] ) ? 1 : 0;
    $settings['anonymize_ip'] = ! empty( $settings['anonymize_ip'] ) ? 1 : 0;
    $settings['email_alert']  = ! empty( $settings['email_alert'] ) ? 1 : 0;

    $settings['directory'] = wp_audio_reader_sanitize_log_directory( $settings['directory'] );
    if ( '' === $settings['directory'] ) {
        $settings['directory'] = $defaults['directory'];
    }

    $settings['max_size_mb'] = isset( $settings['max_size_mb'] ) ? floatval( $settings['max_size_mb'] ) : $defaults['max_size_mb'];
    if ( $settings['max_size_mb'] <= 0 ) {
        $settings['max_size_mb'] = $defaults['max_size_mb'];
    }

    $settings['retention_months'] = isset( $settings['retention_months'] ) ? intval( $settings['retention_months'] ) : $defaults['retention_months'];
    if ( $settings['retention_months'] < 0 ) {
        $settings['retention_months'] = $defaults['retention_months'];
    }

    $allowed_levels            = array( 'ERROR', 'INFO', 'DEBUG' );
    $settings['log_level']     = strtoupper( $settings['log_level'] ?? WP_AUDIO_READER_USER_LOG_DEFAULT_LEVEL );
    if ( ! in_array( $settings['log_level'], $allowed_levels, true ) ) {
        $settings['log_level'] = WP_AUDIO_READER_USER_LOG_DEFAULT_LEVEL;
    }

    $settings['error_threshold'] = isset( $settings['error_threshold'] ) ? intval( $settings['error_threshold'] ) : $defaults['error_threshold'];
    if ( $settings['error_threshold'] <= 0 ) {
        $settings['error_threshold'] = $defaults['error_threshold'];
    }

    return $settings;
}

function wp_audio_reader_sanitize_user_log_settings( $input ) {
    $defaults = wp_audio_reader_get_default_user_log_settings();
    $output   = array();

    $output['enabled']      = ! empty( $input['enabled'] ) ? 1 : 0;
    $output['anonymize_ip'] = ! empty( $input['anonymize_ip'] ) ? 1 : 0;
    $output['email_alert']  = ! empty( $input['email_alert'] ) ? 1 : 0;

    $dir = isset( $input['directory'] ) ? $input['directory'] : '';
    $dir = wp_audio_reader_sanitize_log_directory( $dir );
    $output['directory'] = '' !== $dir ? $dir : $defaults['directory'];

    $max_size = isset( $input['max_size_mb'] ) ? floatval( $input['max_size_mb'] ) : $defaults['max_size_mb'];
    if ( $max_size <= 0 ) {
        $max_size = $defaults['max_size_mb'];
    }
    $output['max_size_mb'] = min( 512, max( 1, $max_size ) );

    $retention = isset( $input['retention_months'] ) ? intval( $input['retention_months'] ) : $defaults['retention_months'];
    if ( $retention < 0 ) {
        $retention = $defaults['retention_months'];
    }
    $output['retention_months'] = min( 36, $retention );

    $allowed_levels        = array( 'ERROR', 'INFO', 'DEBUG' );
    $level                 = isset( $input['log_level'] ) ? strtoupper( $input['log_level'] ) : WP_AUDIO_READER_USER_LOG_DEFAULT_LEVEL;
    $output['log_level']   = in_array( $level, $allowed_levels, true ) ? $level : WP_AUDIO_READER_USER_LOG_DEFAULT_LEVEL;

    $threshold = isset( $input['error_threshold'] ) ? intval( $input['error_threshold'] ) : $defaults['error_threshold'];
    if ( $threshold <= 0 ) {
        $threshold = $defaults['error_threshold'];
    }
    $output['error_threshold'] = min( 100, $threshold );

    return $output;
}

function wp_audio_reader_get_user_log_directory( $settings = null ) {
    if ( null === $settings ) {
        $settings = wp_audio_reader_get_user_log_settings();
    }

    return untrailingslashit( $settings['directory'] ?? wp_audio_reader_get_default_log_directory() );
}

function wp_audio_reader_get_user_log_file_path( $timestamp = null, $settings = null ) {
    if ( null === $timestamp ) {
        $timestamp = current_time( 'timestamp' );
    }

    $directory = wp_audio_reader_get_user_log_directory( $settings );
    $filename  = 'wp-audio-reader-userlog-' . wp_date( 'Y-m', $timestamp ) . '.txt';

    return trailingslashit( $directory ) . $filename;
}

function wp_audio_reader_user_log_levels() {
    return array(
        'ERROR' => 0,
        'INFO'  => 1,
        'DEBUG' => 2,
    );
}

function wp_audio_reader_user_log_level_allows( $level, $settings = null ) {
    $settings = $settings ? $settings : wp_audio_reader_get_user_log_settings();
    $map      = wp_audio_reader_user_log_levels();

    $current_level = strtoupper( $settings['log_level'] ?? WP_AUDIO_READER_USER_LOG_DEFAULT_LEVEL );
    $level         = strtoupper( $level );

    $current_rank = isset( $map[ $current_level ] ) ? $map[ $current_level ] : $map[ WP_AUDIO_READER_USER_LOG_DEFAULT_LEVEL ];
    $level_rank   = isset( $map[ $level ] ) ? $map[ $level ] : $map['INFO'];

    return $level_rank <= $current_rank;
}

function wp_audio_reader_sanitize_user_log_string( $value, $limit = 400 ) {
    if ( is_scalar( $value ) ) {
        $value = wp_strip_all_tags( (string) $value );
    } else {
        $value = wp_json_encode( $value );
    }

    $value = preg_replace( '/[\r\n]+/', ' ', $value );
    $value = trim( (string) $value );

    if ( $limit > 0 && strlen( $value ) > $limit ) {
        $value = substr( $value, 0, $limit - 3 ) . '...';
    }

    return $value;
}

function wp_audio_reader_sanitize_user_log_detail_value( $value, $depth = 0 ) {
    if ( $depth >= 6 ) {
        return wp_audio_reader_sanitize_user_log_string( $value, 4000 );
    }

    if ( is_array( $value ) ) {
        $clean = array();
        foreach ( $value as $key => $item ) {
            $clean_key          = is_string( $key ) ? wp_audio_reader_sanitize_user_log_string( $key, 120 ) : $key;
            $clean[ $clean_key ] = wp_audio_reader_sanitize_user_log_detail_value( $item, $depth + 1 );
        }
        return $clean;
    }

    if ( is_object( $value ) ) {
        return wp_audio_reader_sanitize_user_log_detail_value( (array) $value, $depth + 1 );
    }

    if ( is_bool( $value ) || null === $value || is_int( $value ) ) {
        return $value;
    }

    if ( is_float( $value ) ) {
        return is_finite( $value ) ? $value : null;
    }

    return wp_audio_reader_sanitize_user_log_string( $value, 4000 );
}

function wp_audio_reader_cleanup_user_logs( $settings = null, $manual = false ) {
    if ( null === $settings ) {
        $settings = wp_audio_reader_get_user_log_settings();
    }

    $retention = isset( $settings['retention_months'] ) ? intval( $settings['retention_months'] ) : 0;
    if ( $retention <= 0 ) {
        return array();
    }

    $dir = wp_audio_reader_get_user_log_directory( $settings );
    if ( ! is_dir( $dir ) ) {
        return array();
    }

    $pattern  = trailingslashit( $dir ) . 'wp-audio-reader-userlog-*.txt';
    $files    = glob( $pattern );
    $deleted  = array();
    $cutoff   = strtotime( sprintf( '-%d months', $retention ), strtotime( wp_date( 'Y-m-01' ) ) );

    if ( empty( $files ) ) {
        return array();
    }

    foreach ( $files as $file ) {
        if ( ! preg_match( '/userlog-(\d{4})-(\d{2})\.txt$/', $file, $matches ) ) {
            continue;
        }

        $file_time = strtotime( $matches[1] . '-' . $matches[2] . '-01 00:00:00' );
        if ( false === $file_time ) {
            continue;
        }

        if ( $file_time < $cutoff ) {
            if ( @unlink( $file ) ) {
                $deleted[] = basename( $file );
            }
        }
    }

    if ( $manual && ! empty( $deleted ) ) {
        wp_audio_reader_add_log_notice( sprintf( __( 'Deleted %d old user log file(s).', 'wp-audio-reader' ), count( $deleted ) ), 'success' );
    }

    return $deleted;
}

function wp_audio_reader_track_user_log_error_frequency( $settings ) {
    $state = get_option( WP_AUDIO_READER_LOG_STATE_OPTION, array() );
    if ( ! is_array( $state ) ) {
        $state = array();
    }

    $now    = time();
    $bucket = gmdate( 'YmdH', $now );
    if ( empty( $state['user_error_counts'] ) || ! is_array( $state['user_error_counts'] ) ) {
        $state['user_error_counts'] = array();
    }

    if ( ! isset( $state['user_error_counts'][ $bucket ] ) ) {
        $state['user_error_counts'][ $bucket ] = 1;
    } else {
        $state['user_error_counts'][ $bucket ]++;
    }

    $count = max( 1, intval( $state['user_error_counts'][ $bucket ] ) );

    if ( count( $state['user_error_counts'] ) > 48 ) {
        $state['user_error_counts'] = array_slice( $state['user_error_counts'], -48, null, true );
    }

    if ( empty( $state['user_error_alerts'] ) || ! is_array( $state['user_error_alerts'] ) ) {
        $state['user_error_alerts'] = array();
    }

    $threshold    = max( 1, intval( $settings['error_threshold'] ) );
    $should_alert = false;

    if ( $count >= $threshold ) {
        $previous_alert_count = isset( $state['user_error_alerts'][ $bucket ] ) ? intval( $state['user_error_alerts'][ $bucket ] ) : 0;
        if ( $count > $previous_alert_count ) {
            $should_alert = true;
            $state['user_error_alerts'][ $bucket ] = $count;
        }
    }

    if ( count( $state['user_error_alerts'] ) > 48 ) {
        $state['user_error_alerts'] = array_slice( $state['user_error_alerts'], -48, null, true );
    }

    update_option( WP_AUDIO_READER_LOG_STATE_OPTION, $state );

    if ( $should_alert ) {
        $message = sprintf(
            __( 'User activity log detected %1$d JavaScript/API errors within the last hour.', 'wp-audio-reader' ),
            $count
        );
        wp_audio_reader_maybe_send_log_email( 'user_errors', __( 'WP Audio Reader user log alert', 'wp-audio-reader' ), $message, $settings );
        $old_value = 'threshold:' . $threshold;
        $new_value = 'count:' . $count;
        wp_audio_reader_write_admin_log( 'USER_LOG_ALERT', __( 'User Logs', 'wp-audio-reader' ), 'errors', $old_value, $new_value, 'info', $settings, true );
    }
}

function wp_audio_reader_write_user_log( $level, $event, $data = array(), $settings = null, $force = false ) {
    $settings = $settings ? $settings : wp_audio_reader_get_user_log_settings();
    $level    = strtoupper( (string) $level );
    $allowed  = array( 'ERROR', 'INFO', 'DEBUG' );
    if ( ! in_array( $level, $allowed, true ) ) {
        $level = WP_AUDIO_READER_USER_LOG_DEFAULT_LEVEL;
    }

    if ( empty( $settings['enabled'] ) && ! $force ) {
        return false;
    }

    if ( ! $force && ! wp_audio_reader_user_log_level_allows( $level, $settings ) ) {
        return false;
    }

    $dir = wp_audio_reader_get_user_log_directory( $settings );
    if ( ! wp_audio_reader_ensure_log_directory( $dir, $settings ) ) {
        return false;
    }

    $file        = wp_audio_reader_get_user_log_file_path( null, $settings );
    $file_exists = file_exists( $file );
    $max_bytes   = (float) $settings['max_size_mb'] * MB_IN_BYTES;
    $state       = wp_audio_reader_get_log_state();
    $keys        = wp_audio_reader_get_log_limit_keys( 'user' );
    $email_sent  = ! empty( $state[ $keys['email'] ] );
    $suspended   = ! empty( $state[ $keys['suspended'] ] );
    $size        = $file_exists ? filesize( $file ) : 0;
    if ( false === $size ) {
        $size = 0;
    }

    if ( ! $file_exists || $max_bytes <= 0 || $size < $max_bytes ) {
        if ( $email_sent || $suspended ) {
            wp_audio_reader_update_log_state(
                array(
                    $keys['email']     => false,
                    $keys['suspended'] => false,
                )
            );
            $email_sent = false;
            $suspended  = false;
        }
    }

    if ( $max_bytes > 0 && $file_exists && $size >= $max_bytes ) {
        $message = sprintf( __( 'User activity log file reached the configured size limit (%s).', 'wp-audio-reader' ), wp_audio_reader_human_size( $max_bytes ) );
        if ( ! $email_sent ) {
            wp_audio_reader_add_log_notice( $message, 'warning' );
            wp_audio_reader_maybe_send_log_email( 'user_log_size', __( 'WP Audio Reader user log limit reached', 'wp-audio-reader' ), $message, $settings );
            wp_audio_reader_update_log_state( array( $keys['email'] => true ) );
            $email_sent = true;
        }

        if ( $size >= ( 2 * $max_bytes ) ) {
            if ( ! $suspended ) {
                $timestamp       = wp_date( 'Y-m-d H:i:s', current_time( 'timestamp' ) );
                $suspension_note = '[SYSTEM] Log suspended due to file size >2x limit.';
                $system_entry    = array(
                    'timestamp'  => $timestamp,
                    'level'      => 'INFO',
                    'event'      => 'SYSTEM',
                    'user_id'    => 0,
                    'user_label' => 'system',
                    'session'    => '',
                    'ip'         => '',
                    'user_role'  => 'system',
                    'playback'   => array(),
                    'details'    => array( 'message' => $suspension_note ),
                );
                $system_written = file_put_contents( $file, wp_json_encode( $system_entry ) . "\n", FILE_APPEND | LOCK_EX );
                if ( false === $system_written ) {
                    $error_message = __( 'Failed to append suspension notice to the WP Audio Reader user log.', 'wp-audio-reader' );
                    wp_audio_reader_add_log_notice( $error_message );
                    wp_audio_reader_maybe_send_log_email( 'user_log_write', __( 'WP Audio Reader user log error', 'wp-audio-reader' ), $error_message, $settings );
                }
            }

            wp_audio_reader_update_log_state( array( $keys['suspended'] => true ) );
            return false;
        }
    }

    $user_id    = isset( $data['user_id'] ) ? intval( $data['user_id'] ) : get_current_user_id();
    $user_label = isset( $data['user_label'] ) ? wp_audio_reader_sanitize_user_log_string( $data['user_label'], 120 ) : '';
    if ( '' === $user_label && $user_id ) {
        $user      = get_userdata( $user_id );
        $user_label = $user && $user->exists() ? $user->display_name : 'user';
    }

    $session = isset( $data['session'] ) ? sanitize_key( $data['session'] ) : '';
    if ( '' === $session ) {
        $session = wp_generate_uuid4();
    }

    $playback = array(
        'type'     => sanitize_key( $data['playback_type'] ?? '' ),
        'position' => isset( $data['position'] ) ? round( floatval( $data['position'] ), 3 ) : null,
        'duration' => isset( $data['duration'] ) ? round( floatval( $data['duration'] ), 3 ) : null,
        'speed'    => isset( $data['speed'] ) ? round( floatval( $data['speed'] ), 3 ) : null,
        'volume'   => isset( $data['volume'] ) ? round( floatval( $data['volume'] ), 3 ) : null,
        'delta'    => isset( $data['delta'] ) ? round( floatval( $data['delta'] ), 3 ) : null,
        'playtime' => isset( $data['playtime'] ) ? round( floatval( $data['playtime'] ), 3 ) : null,
    );

    foreach ( $playback as $key => $value ) {
        if ( null === $value || '' === $value ) {
            unset( $playback[ $key ] );
        }
    }

    $details = array();
    if ( isset( $data['details'] ) ) {
        $normalized_details = wp_audio_reader_sanitize_user_log_detail_value( $data['details'] );
        if ( is_array( $normalized_details ) ) {
            $details = $normalized_details;
        }
    }

    $extra_keys = array(
        'message',
        'stack',
        'source',
        'context',
        'debug',
        'notes',
        'errors',
        'client_timestamp',
        'bridge',
        'player_state',
        'source_meta',
        'error_details',
        'rejection',
    );
    foreach ( $extra_keys as $key ) {
        if ( isset( $data[ $key ] ) ) {
            $details[ $key ] = wp_audio_reader_sanitize_user_log_detail_value( $data[ $key ] );
        }
    }

    if ( isset( $data['trigger'] ) && '' !== $data['trigger'] ) {
        $details['trigger'] = wp_audio_reader_sanitize_user_log_string( $data['trigger'], 80 );
    }

    $browser_identifier = isset( $data['browser_identifier'] ) ? wp_audio_reader_sanitize_user_log_string( $data['browser_identifier'], 120 ) : '';
    $os_identifier      = isset( $data['os_identifier'] ) ? wp_audio_reader_sanitize_user_log_string( $data['os_identifier'], 120 ) : '';
    if ( '' !== $browser_identifier || '' !== $os_identifier ) {
        $existing_notes = isset( $details['notes'] ) ? wp_audio_reader_sanitize_user_log_string( $details['notes'], 4000 ) : '';
        $env_parts      = array();
        if ( '' !== $browser_identifier ) {
            $env_parts[] = 'browser=' . $browser_identifier;
        }
        if ( '' !== $os_identifier ) {
            $env_parts[] = 'os=' . $os_identifier;
        }
        $env_note = 'client[' . implode( '; ', $env_parts ) . ']';
        $details['notes'] = '' !== $existing_notes
            ? wp_audio_reader_sanitize_user_log_string( $existing_notes . ' | ' . $env_note, 4000 )
            : $env_note;
    }

    $page = array();
    if ( ! empty( $data['page_url'] ) ) {
        $page['url'] = esc_url_raw( $data['page_url'] );
    }
    if ( ! empty( $data['page_title'] ) ) {
        $page['title'] = wp_audio_reader_sanitize_user_log_string( $data['page_title'], 200 );
    }
    if ( ! empty( $data['referrer'] ) ) {
        $page['referrer'] = wp_audio_reader_sanitize_user_log_string( $data['referrer'], 200 );
    }
    $page = array_filter( $page );

    $timestamp = wp_date( 'Y-m-d H:i:s', current_time( 'timestamp' ) );

    $entry = array(
        'timestamp'   => $timestamp,
        'level'       => $level,
        'event'       => wp_audio_reader_sanitize_user_log_string( $event, 80 ),
        'user_id'     => $user_id,
        'user_label'  => $user_label,
        'session'     => substr( $session, 0, 64 ),
        'ip'          => wp_audio_reader_maybe_anonymize_ip( wp_audio_reader_get_ip_address(), $settings ),
        'user_role'   => sanitize_key( $data['user_role'] ?? '' ),
        'playback'    => $playback,
        'details'     => $details,
    );

    if ( ! empty( $page ) ) {
        $entry['page'] = $page;
    }

    array_walk_recursive(
        $entry,
        function ( &$value, $key ) use ( $settings ) {
            if ( is_string( $value ) ) {
                $pattern = wp_audio_reader_detect_suspicious_pattern( $value );
                if ( '' !== $pattern ) {
                    wp_audio_reader_handle_suspicious_pattern( __( 'User Logs', 'wp-audio-reader' ), $key, $pattern, $settings );
                }
            }
        }
    );

    $encoded = wp_json_encode( $entry ) . "\n";
    $written = file_put_contents( $file, $encoded, FILE_APPEND | LOCK_EX );
    if ( false === $written ) {
        $message = __( 'Failed to write to the WP Audio Reader user log file.', 'wp-audio-reader' );
        wp_audio_reader_add_log_notice( $message );
        wp_audio_reader_maybe_send_log_email( 'user_log_write', __( 'WP Audio Reader user log error', 'wp-audio-reader' ), $message, $settings );
        return false;
    }

    if ( 'ERROR' === $level ) {
        wp_audio_reader_track_user_log_error_frequency( $settings );
    }

    wp_audio_reader_cleanup_user_logs( $settings );

    return true;
}

function wp_audio_reader_get_user_log_files( $settings = null ) {
    $settings = $settings ? $settings : wp_audio_reader_get_user_log_settings();

    $dir = wp_audio_reader_get_user_log_directory( $settings );
    if ( ! is_dir( $dir ) ) {
        return array();
    }

    $pattern = trailingslashit( $dir ) . 'wp-audio-reader-userlog-*.txt';
    $files   = glob( $pattern );
    if ( empty( $files ) ) {
        return array();
    }

    $list = array();
    foreach ( $files as $path ) {
        $size = filesize( $path );
        $list[] = array(
            'path'      => $path,
            'name'      => basename( $path ),
            'size'      => $size,
            'size_hr'   => wp_audio_reader_human_size( $size ),
            'modified'  => filemtime( $path ),
        );
    }

    usort(
        $list,
        function ( $a, $b ) {
            return strcmp( $b['name'], $a['name'] );
        }
    );

    return $list;
}

function wp_audio_reader_resolve_user_log_file_by_name( $filename, $settings = null ) {
    $settings = $settings ? $settings : wp_audio_reader_get_user_log_settings();

    $filename = trim( (string) $filename );
    if ( '' === $filename ) {
        return wp_audio_reader_get_user_log_file_path( null, $settings );
    }

    $filename = basename( $filename );
    if ( ! preg_match( '/^wp-audio-reader-userlog-\d{4}-\d{2}\.txt$/', $filename ) ) {
        return '';
    }

    $path = trailingslashit( wp_audio_reader_get_user_log_directory( $settings ) ) . $filename;
    return file_exists( $path ) ? $path : '';
}

function wp_audio_reader_quarantine_user_log( $file, $reason, $settings = null ) {
    if ( '' === $file || ! file_exists( $file ) ) {
        return false;
    }

    $reason = wp_audio_reader_sanitize_user_log_string( $reason, 200 );
    if ( '' === $reason ) {
        return false;
    }

    $dir = dirname( $file );
    $name = basename( $file );
    $suffix = '.quarantine-' . gmdate( 'Ymd-His' );
    $target = trailingslashit( $dir ) . $name . $suffix;

    if ( ! @rename( $file, $target ) ) {
        return false;
    }

    $message = sprintf(
        __( 'User log file %1$s moved to quarantine (%2$s).', 'wp-audio-reader' ),
        $name,
        $reason
    );
    wp_audio_reader_add_log_notice( $message, 'error' );
    wp_audio_reader_maybe_send_log_email( 'user_log_corruption', __( 'WP Audio Reader user log quarantined', 'wp-audio-reader' ), $message, $settings );

    return $target;
}

function wp_audio_reader_query_user_log_entries( $args = array(), $settings = null ) {
    $settings = $settings ? $settings : wp_audio_reader_get_user_log_settings();

    $defaults = array(
        'file'       => '',
        'limit'      => 200,
        'order'      => 'desc',
        'user'       => '',
        'level'      => '',
        'event'      => '',
        'type'       => '',
        'page_url'   => '',
        'start_date' => '',
        'end_date'   => '',
        'page'       => 1,
        'per_page'   => 10,
    );

    $args = wp_parse_args( $args, $defaults );
    $file = wp_audio_reader_resolve_user_log_file_by_name( $args['file'], $settings );
    if ( '' === $file || ! file_exists( $file ) ) {
        return array(
            'entries' => array(),
            'users'   => array(),
            'events'  => array(),
            'file'    => '',
            'matched' => 0,
            'total'   => 0,
            'has_more'=> false,
        );
    }

    $lines = @file( $file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
    if ( ! is_array( $lines ) ) {
        $lines = array();
    }

    if ( 'asc' !== strtolower( $args['order'] ) ) {
        $lines = array_reverse( $lines );
    }

    $per_page = isset( $args['per_page'] ) ? intval( $args['per_page'] ) : 0;
    if ( $per_page <= 0 ) {
        $per_page = intval( $args['limit'] );
    }
    $per_page = max( 10, min( 1000, $per_page ) );
    $page   = max( 1, intval( $args['page'] ) );
    $offset = ( $page - 1 ) * $per_page;

    $user_filter  = trim( (string) $args['user'] );
    $level_filter = strtoupper( trim( (string) $args['level'] ) );
    $event_filter = trim( (string) $args['event'] );
    $type_filter  = strtolower( trim( (string) $args['type'] ) );
    $page_filter  = trim( (string) $args['page_url'] );
    $start_filter = $args['start_date'] ? strtotime( $args['start_date'] . ' 00:00:00' ) : null;
    $end_filter   = $args['end_date'] ? strtotime( $args['end_date'] . ' 23:59:59' ) : null;

    $entries   = array();
    $users     = array();
    $events    = array();
    $types     = array();
    $matched   = 0;
    $collected = 0;
    $total     = 0;

    foreach ( $lines as $raw ) {
        $decoded = json_decode( $raw, true );
        if ( null === $decoded || ! is_array( $decoded ) ) {
            $reason      = __( 'invalid JSON entry detected', 'wp-audio-reader' );
            $quarantined = wp_audio_reader_quarantine_user_log( $file, $reason, $settings );
            if ( $quarantined ) {
                $reason_note = wp_audio_reader_sanitize_user_log_string( $reason, 200 );
                $new_value   = basename( $quarantined );
                if ( '' !== $reason_note ) {
                    $new_value .= ' reason=' . $reason_note;
                }
                wp_audio_reader_write_admin_log( 'QUARANTINE', __( 'User Logs', 'wp-audio-reader' ), basename( $file ), 'active', $new_value, 'warning', $settings, true );
            }
            break;
        }

        $timestamp = strtotime( $decoded['timestamp'] ?? '' );
        $total++;
        if ( null !== $start_filter && ( false === $timestamp || $timestamp < $start_filter ) ) {
            continue;
        }
        if ( null !== $end_filter && ( false === $timestamp || $timestamp > $end_filter ) ) {
            continue;
        }

        $user_label = (string) ( $decoded['user_label'] ?? '' );
        if ( $user_filter ) {
            $matches_label = false !== stripos( $user_label, $user_filter );
            $matches_id    = (string) ( $decoded['user_id'] ?? '' ) === $args['user'];
            if ( ! $matches_label && ! $matches_id ) {
                continue;
            }
        }

        $entry_level = strtoupper( (string) ( $decoded['level'] ?? '' ) );
        if ( $level_filter && $level_filter !== $entry_level ) {
            continue;
        }

        $entry_event = (string) ( $decoded['event'] ?? '' );
        if ( $event_filter && false === stripos( $entry_event, $event_filter ) ) {
            continue;
        }

        if ( '' !== $type_filter ) {
            $entry_type = strtolower( (string) ( $decoded['playback']['type'] ?? '' ) );
            if ( $entry_type !== $type_filter ) {
                continue;
            }
        }

        if ( '' !== $page_filter ) {
            $page_url = (string) ( $decoded['page']['url'] ?? '' );
            if ( '' === $page_url || false === stripos( $page_url, $page_filter ) ) {
                continue;
            }
        }

        $matched++;
        if ( $matched <= $offset ) {
            continue;
        }

        if ( $collected < $per_page ) {
            $decoded['timestamp_unix'] = $timestamp;
            $decoded['ip']             = $decoded['ip'] ?? '';
            $entries[]                 = $decoded;
            $collected++;
        }

        if ( ! empty( $decoded['user_label'] ) ) {
            $users[ $decoded['user_label'] ] = $decoded['user_label'];
        }
        if ( ! empty( $decoded['event'] ) ) {
            $events[ $decoded['event'] ] = $decoded['event'];
        }
        if ( ! empty( $decoded['playback']['type'] ) ) {
            $types[ strtolower( $decoded['playback']['type'] ) ] = strtolower( $decoded['playback']['type'] );
        }
    }

    return array(
        'entries' => $entries,
        'users'   => array_values( $users ),
        'events'  => array_values( $events ),
        'types'   => array_values( array_unique( $types ) ),
        'file'    => $file,
        'matched' => $matched,
        'total'   => $total,
        'has_more'=> ( $matched > ( $offset + $collected ) ),
    );
}

function wp_audio_reader_prepare_user_log_status( $settings = null ) {
    $settings = $settings ? $settings : wp_audio_reader_get_user_log_settings();

    $file      = wp_audio_reader_get_user_log_file_path( null, $settings );
    $file_exists = file_exists( $file );
    $size      = $file_exists ? filesize( $file ) : 0;
    $max_bytes = (float) $settings['max_size_mb'] * MB_IN_BYTES;
    $percent   = ( $max_bytes > 0 && $size > 0 ) ? min( 100, ( $size / $max_bytes ) * 100 ) : 0;

    $warning_threshold = (float) apply_filters( 'wp_audio_reader_user_log_warning_threshold', 80 );

    $status = array(
        'file_path'     => $file,
        'file_exists'   => $file_exists,
        'file_size'     => $size,
        'file_size_hr'  => wp_audio_reader_human_size( $size ),
        'max_size'      => $max_bytes,
        'max_size_hr'   => wp_audio_reader_human_size( $max_bytes ),
        'percent'       => $percent,
        'directory'     => wp_audio_reader_get_user_log_directory( $settings ),
        'current_file'  => basename( $file ),
        'over_limit'    => ( $max_bytes > 0 && $size > $max_bytes ),
        'warning_threshold' => $warning_threshold,
        'near_limit'    => ( $max_bytes > 0 && $percent >= $warning_threshold ),
    );

    return $status;
}

function wp_audio_reader_user_logs_redirect_url() {
    $url = wp_get_referer();
    if ( ! $url || false === strpos( $url, 'wp_audio_reader_logs' ) ) {
        $url = admin_url( 'admin.php?page=wp_audio_reader_logs&tab=user' );
    }
    return $url;
}

function wp_audio_reader_handle_download_user_log() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to access this page.', 'wp-audio-reader' ) );
    }

    $log_name    = isset( $_GET['log'] ) ? sanitize_text_field( wp_unslash( $_GET['log'] ) ) : '';
    $nonce_action = 'wp_audio_reader_download_user_log' . ( $log_name ? '_' . $log_name : '' );
    check_admin_referer( $nonce_action );

    $settings = wp_audio_reader_get_user_log_settings();
    $file     = wp_audio_reader_resolve_user_log_file_by_name( $log_name, $settings );
    if ( '' === $file || ! file_exists( $file ) ) {
        wp_audio_reader_add_log_notice( __( 'User activity log file does not exist yet.', 'wp-audio-reader' ), 'warning' );
        wp_safe_redirect( wp_audio_reader_user_logs_redirect_url() );
        exit;
    }

    $basename = basename( $file );
    wp_audio_reader_write_admin_log( 'DOWNLOAD', __( 'User Logs', 'wp-audio-reader' ), $basename, '', $basename, 'success', $settings, true );

    nocache_headers();
    header( 'Content-Type: text/plain; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename=' . $basename );
    header( 'Content-Length: ' . filesize( $file ) );
    readfile( $file );
    exit;
}

function wp_audio_reader_handle_delete_user_log() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to access this page.', 'wp-audio-reader' ) );
    }

    $log_name     = isset( $_GET['log'] ) ? sanitize_text_field( wp_unslash( $_GET['log'] ) ) : '';
    $nonce_action = 'wp_audio_reader_delete_user_log' . ( $log_name ? '_' . $log_name : '' );
    check_admin_referer( $nonce_action );

    $settings = wp_audio_reader_get_user_log_settings();
    $file     = wp_audio_reader_resolve_user_log_file_by_name( $log_name, $settings );
    if ( '' === $file || ! file_exists( $file ) ) {
        wp_audio_reader_add_log_notice( __( 'User activity log file does not exist yet.', 'wp-audio-reader' ), 'warning' );
        wp_safe_redirect( wp_audio_reader_user_logs_redirect_url() );
        exit;
    }

    $basename = basename( $file );
    if ( @unlink( $file ) ) {
        wp_audio_reader_add_log_notice( __( 'Selected user log file deleted.', 'wp-audio-reader' ), 'success' );
        wp_audio_reader_write_admin_log( 'DELETE_LOG', __( 'User Logs', 'wp-audio-reader' ), $basename, 'present', 'deleted', 'success', $settings, true );
        wp_audio_reader_reset_log_limit_state( 'user' );
    } else {
        wp_audio_reader_add_log_notice( __( 'Failed to delete the selected user log file.', 'wp-audio-reader' ), 'error' );
        wp_audio_reader_write_admin_log( 'DELETE_LOG', __( 'User Logs', 'wp-audio-reader' ), $basename, 'present', 'failed', 'error', $settings, true );
    }

    wp_safe_redirect( wp_audio_reader_user_logs_redirect_url() );
    exit;
}

function wp_audio_reader_handle_delete_old_user_logs() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to access this page.', 'wp-audio-reader' ) );
    }

    check_admin_referer( 'wp_audio_reader_delete_old_user_logs' );

    $settings = wp_audio_reader_get_user_log_settings();
    $deleted  = wp_audio_reader_cleanup_user_logs( $settings, true );

    if ( ! empty( $deleted ) ) {
        foreach ( $deleted as $file ) {
            wp_audio_reader_write_admin_log( 'DELETE_LOG', __( 'User Logs', 'wp-audio-reader' ), $file, 'old', 'deleted', 'success', $settings, true );
        }
    }

    if ( empty( $deleted ) ) {
        wp_audio_reader_add_log_notice( __( 'No user log files met the deletion criteria.', 'wp-audio-reader' ), 'warning' );
    }

    wp_safe_redirect( wp_audio_reader_user_logs_redirect_url() );
    exit;
}

function wp_audio_reader_log_user_log_settings_update( $old_value, $value, $option ) {
    if ( ! function_exists( 'wp_audio_reader_log_option_changes' ) ) {
        return;
    }

    $log_settings = wp_audio_reader_get_log_settings();

    wp_audio_reader_log_option_changes(
        $old_value,
        $value,
        __( 'User Log Settings', 'wp-audio-reader' ),
        $log_settings,
        true
    );

    if ( function_exists( 'wp_audio_reader_flush_detected_caches' ) && function_exists( 'wp_audio_reader_log_cache_flush_result' ) ) {
        $flush = wp_audio_reader_flush_detected_caches();
        wp_audio_reader_log_cache_flush_result( $flush, $log_settings, true );
    }
}

function wp_audio_reader_register_user_log_settings() {
    register_setting(
        'wp_audio_reader_user_logs_group',
        WP_AUDIO_READER_USER_LOG_SETTINGS_OPTION,
        'wp_audio_reader_sanitize_user_log_settings'
    );
}

function wp_audio_reader_register_user_log_actions() {
    add_action( 'admin_post_wp_audio_reader_download_user_log', 'wp_audio_reader_handle_download_user_log' );
    add_action( 'admin_post_wp_audio_reader_delete_user_log', 'wp_audio_reader_handle_delete_user_log' );
    add_action( 'admin_post_wp_audio_reader_delete_old_user_logs', 'wp_audio_reader_handle_delete_old_user_logs' );
}

add_action( 'admin_init', 'wp_audio_reader_register_user_log_settings' );
add_action( 'admin_init', 'wp_audio_reader_register_user_log_actions' );
add_action( 'update_option_' . WP_AUDIO_READER_USER_LOG_SETTINGS_OPTION, 'wp_audio_reader_log_user_log_settings_update', 10, 3 );

function wp_audio_reader_handle_user_log_ajax() {
    $settings = wp_audio_reader_get_user_log_settings();
    if ( empty( $settings['enabled'] ) ) {
        wp_send_json_success( array( 'logged' => false ) );
    }

    check_ajax_referer( 'wp_audio_reader_user_log', 'nonce' );

    $client_key = 'wp_audio_reader_user_log_' . md5( wp_audio_reader_get_ip_address() . '|' . ( $_SERVER['HTTP_USER_AGENT'] ?? '' ) );
    $hits       = (int) get_transient( $client_key );
    if ( $hits >= 120 ) {
        wp_send_json_error( array( 'message' => __( 'Too many log events.', 'wp-audio-reader' ) ), 429 );
    }
    set_transient( $client_key, $hits + 1, MINUTE_IN_SECONDS );

    $payload = isset( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : '';
    if ( '' === $payload ) {
        wp_send_json_error( array( 'message' => __( 'Missing payload.', 'wp-audio-reader' ) ), 400 );
    }

    if ( strlen( (string) $payload ) > 65536 ) {
        wp_send_json_error( array( 'message' => __( 'Payload too large.', 'wp-audio-reader' ) ), 413 );
    }

    $decoded = json_decode( $payload, true );
    if ( ! is_array( $decoded ) ) {
        wp_send_json_error( array( 'message' => __( 'Invalid payload.', 'wp-audio-reader' ) ), 400 );
    }

    $level = isset( $decoded['level'] ) ? $decoded['level'] : WP_AUDIO_READER_USER_LOG_DEFAULT_LEVEL;
    $event = isset( $decoded['event'] ) ? $decoded['event'] : 'UNKNOWN';

    $result = wp_audio_reader_write_user_log( $level, $event, $decoded, $settings );

    if ( ! $result ) {
        wp_send_json_error( array( 'message' => __( 'User event logging failed.', 'wp-audio-reader' ) ), 500 );
    }

    wp_send_json_success( array( 'logged' => true ) );
}

add_action( 'wp_ajax_' . WP_AUDIO_READER_USER_LOG_EVENT_ACTION, 'wp_audio_reader_handle_user_log_ajax' );
add_action( 'wp_ajax_nopriv_' . WP_AUDIO_READER_USER_LOG_EVENT_ACTION, 'wp_audio_reader_handle_user_log_ajax' );

function wp_audio_reader_get_user_log_frontend_config() {
    $settings = wp_audio_reader_get_user_log_settings();
    $user_id  = get_current_user_id();
    $user     = $user_id ? get_userdata( $user_id ) : null;

    $user_label = '';
    if ( $user && $user->exists() ) {
        $user_label = $user->display_name;
        if ( '' === trim( $user_label ) ) {
            $user_label = $user->user_login;
        }
    }

    $user_role = '';
    if ( $user && $user->exists() && ! empty( $user->roles ) && is_array( $user->roles ) ) {
        $user_role = sanitize_key( reset( $user->roles ) );
    }

    return array(
        'enabled'      => ! empty( $settings['enabled'] ),
        'level'        => strtoupper( $settings['log_level'] ?? WP_AUDIO_READER_USER_LOG_DEFAULT_LEVEL ),
        'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
        'nonce'        => wp_create_nonce( 'wp_audio_reader_user_log' ),
        'action'       => WP_AUDIO_READER_USER_LOG_EVENT_ACTION,
        'version'      => WP_AUDIO_READER_VERSION,
        'playerSelector' => '.wp-audio-reader, .war-float',
        'user'         => array(
            'id'    => $user_id,
            'label' => $user_label,
            'role'  => $user_role,
        ),
        'gdprMask'     => ! empty( $settings['anonymize_ip'] ),
        'errorLimit'   => intval( $settings['error_threshold'] ),
    );
}









