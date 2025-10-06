<?php
/**
 * User activity logging subsystem.
 * Version: 2.51
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WP_AUDIO_READER_USER_LOG_SETTINGS_OPTION', 'wp_audio_reader_user_log_settings' );

define( 'WP_AUDIO_READER_USER_LOG_DEFAULT_LEVEL', 'INFO' );

define( 'WP_AUDIO_READER_USER_LOG_EVENT_ACTION', 'wp_audio_reader_user_event' );
define( 'WP_AUDIO_READER_USER_LOG_PLAYBACK_ACTION', 'wp_audio_reader_userlog' );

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

function wp_audio_reader_maybe_initialize_user_log_file( $settings = null ) {
    $settings = $settings ? $settings : wp_audio_reader_get_user_log_settings();

    $dir = wp_audio_reader_get_user_log_directory( $settings );
    if ( ! wp_audio_reader_ensure_log_directory( $dir, $settings ) ) {
        return new WP_Error( 'user_log_directory', __( 'Failed to write to the WP Audio Reader user log file.', 'wp-audio-reader' ) );
    }

    $file = wp_audio_reader_get_user_log_file_path( null, $settings );
    $needs_header = ! file_exists( $file ) || 0 === filesize( $file );
    if ( ! $needs_header ) {
        return true;
    }

    if ( ! file_exists( $file ) ) {
        @touch( $file );
        @chmod( $file, 0644 );
    }

    if ( ! is_writable( $file ) ) {
        return new WP_Error( 'user_log_permission', __( 'User activity log file is not writable.', 'wp-audio-reader' ) );
    }

    $timestamp = wp_date( 'Y-m-d H:i:s', current_time( 'timestamp' ) );
    $ip        = wp_audio_reader_maybe_anonymize_ip( wp_audio_reader_get_ip_address(), $settings );
    $ip        = $ip ? $ip : '-';

    $header_lines = array(
        '# WP Audio Reader — User Activity Log',
        '# Columns: Status | Action | User | Page | Playback | Notes | IP',
    );

    $message = __( 'New user log file initialized', 'wp-audio-reader' );
    $notes   = sprintf(
        'Message: %1$s; Timestamp: %2$s; Trigger: LOG_INIT',
        $message,
        $timestamp
    );

    $columns = array(
        'INFO',
        'LOG_CREATED',
        'User: ' . __( 'System', 'wp-audio-reader' ),
        'Page: -',
        'Type: system; Duration: 0.000; PlayTime: 0.000',
        $notes,
        'IP: ' . $ip,
    );

    $line     = '[' . $timestamp . '] ' . implode( ' | ', $columns );
    $contents = implode( "\n", $header_lines ) . "\n" . $line . "\n";

    $written = file_put_contents( $file, $contents, LOCK_EX );
    if ( false === $written ) {
        return new WP_Error( 'user_log_permission', __( 'Failed to write to the WP Audio Reader user log file.', 'wp-audio-reader' ) );
    }

    wp_audio_reader_add_log_notice( __( 'Log recreated successfully', 'wp-audio-reader' ), 'success' );
    wp_audio_reader_write_admin_log(
        'LOG_CREATED',
        __( 'System', 'wp-audio-reader' ),
        __( 'User log file recreated automatically', 'wp-audio-reader' ),
        '-',
        '-',
        'info',
        null,
        true
    );

    return true;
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
        $state['user_error_counts'] = array( $bucket => 1 );
    } else {
        $state['user_error_counts'][ $bucket ]++;
    }

    $count = intval( $state['user_error_counts'][ $bucket ] );
    update_option( WP_AUDIO_READER_LOG_STATE_OPTION, $state );

    if ( $count >= intval( $settings['error_threshold'] ) ) {
        $message = sprintf(
            __( 'User activity log detected %1$d JavaScript/API errors within the last hour.', 'wp-audio-reader' ),
            $count
        );
        wp_audio_reader_maybe_send_log_email( 'user_errors', __( 'WP Audio Reader user log alert', 'wp-audio-reader' ), $message, $settings );
        wp_audio_reader_write_admin_log( 'USER_LOG_ALERT', __( 'User Logs', 'wp-audio-reader' ), 'errors', $count, $count, 'warning', $settings, true );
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

    $initialized = wp_audio_reader_maybe_initialize_user_log_file( $settings );
    if ( is_wp_error( $initialized ) ) {
        return false;
    }

    $file      = wp_audio_reader_get_user_log_file_path( null, $settings );
    if ( file_exists( $file ) && ! is_writable( $file ) ) {
        return false;
    }
    $max_bytes = (float) $settings['max_size_mb'] * MB_IN_BYTES;
    if ( $max_bytes > 0 && file_exists( $file ) && filesize( $file ) >= $max_bytes ) {
        $message = sprintf( __( 'User activity log file reached the configured size limit (%s).', 'wp-audio-reader' ), wp_audio_reader_human_size( $max_bytes ) );
        wp_audio_reader_add_log_notice( $message, 'warning' );
        wp_audio_reader_maybe_send_log_email( 'user_log_size', __( 'WP Audio Reader user log limit reached', 'wp-audio-reader' ), $message, $settings );
        if ( ! $force ) {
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
    $extra_keys = array( 'message', 'stack', 'source', 'context', 'debug', 'notes', 'errors', 'client_timestamp' );
    foreach ( $extra_keys as $key ) {
        if ( isset( $data[ $key ] ) ) {
            $details[ $key ] = wp_audio_reader_sanitize_user_log_string( $data[ $key ] );
        }
    }

    if ( isset( $data['trigger'] ) && '' !== $data['trigger'] ) {
        $details['trigger'] = wp_audio_reader_sanitize_user_log_string( $data['trigger'], 80 );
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

function wp_audio_reader_append_playback_log_entry( $data = array(), $settings = null ) {
    $settings = $settings ? $settings : wp_audio_reader_get_user_log_settings();

    if ( empty( $settings['enabled'] ) ) {
        return false;
    }

    $mode = isset( $data['mode'] ) ? sanitize_key( $data['mode'] ) : '';
    if ( ! in_array( $mode, array( 'mp3', 'tts' ), true ) ) {
        return new WP_Error( 'invalid_mode', __( 'Invalid playback mode.', 'wp-audio-reader' ) );
    }

    $duration = isset( $data['duration'] ) ? floatval( $data['duration'] ) : 0;
    if ( $duration <= 0 ) {
        return new WP_Error( 'invalid_duration', __( 'Invalid playback duration.', 'wp-audio-reader' ) );
    }

    $playtime = isset( $data['playtime'] ) ? floatval( $data['playtime'] ) : 0;
    if ( $playtime <= 0 ) {
        return new WP_Error( 'invalid_playtime', __( 'Invalid playback playtime.', 'wp-audio-reader' ) );
    }

    $dir = wp_audio_reader_get_user_log_directory( $settings );
    if ( ! wp_audio_reader_ensure_log_directory( $dir, $settings ) ) {
        return new WP_Error( 'log_directory', __( 'Failed to write to the WP Audio Reader user log file.', 'wp-audio-reader' ) );
    }
    if ( ! is_writable( $dir ) ) {
        return new WP_Error( 'user_log_permission', __( 'User activity log directory is not writable.', 'wp-audio-reader' ) );
    }

    $initialized = wp_audio_reader_maybe_initialize_user_log_file( $settings );
    if ( is_wp_error( $initialized ) ) {
        return $initialized;
    }

    $file      = wp_audio_reader_get_user_log_file_path( null, $settings );
    if ( file_exists( $file ) && ! is_writable( $file ) ) {
        return new WP_Error( 'user_log_permission', __( 'User activity log file is not writable.', 'wp-audio-reader' ) );
    }
    $max_bytes = (float) $settings['max_size_mb'] * MB_IN_BYTES;
    if ( $max_bytes > 0 && file_exists( $file ) && filesize( $file ) >= $max_bytes ) {
        $message = sprintf( __( 'User activity log file reached the configured size limit (%s).', 'wp-audio-reader' ), wp_audio_reader_human_size( $max_bytes ) );
        wp_audio_reader_add_log_notice( $message, 'warning' );
        wp_audio_reader_maybe_send_log_email( 'user_log_size', __( 'WP Audio Reader user log limit reached', 'wp-audio-reader' ), $message, $settings );

        return new WP_Error( 'log_full', $message );
    }

    $sanitize_fragment = static function ( $value, $limit = 200 ) {
        $value = is_scalar( $value ) ? (string) $value : wp_json_encode( $value );
        $value = trim( $value );
        $value = preg_replace( '/[\r\n]+/', ' ', $value );
        $value = str_replace( array( ';', '|' ), ' ', $value );
        if ( $limit > 0 && strlen( $value ) > $limit ) {
            $value = substr( $value, 0, $limit - 3 ) . '...';
        }

        return $value;
    };

    $page    = isset( $data['page'] ) ? esc_url_raw( $data['page'] ) : '';
    $page    = $page ? $sanitize_fragment( $page, 400 ) : '';
    $trigger = isset( $data['trigger'] ) ? $sanitize_fragment( $data['trigger'], 120 ) : '';
    $client  = isset( $data['client_ts'] ) ? $sanitize_fragment( $data['client_ts'], 120 ) : '';
    $session = isset( $data['session'] ) ? $sanitize_fragment( $data['session'], 120 ) : '';

    $timestamp = wp_date( 'Y-m-d H:i:s', current_time( 'timestamp' ) );
    $user_id   = isset( $data['user_id'] ) ? intval( $data['user_id'] ) : get_current_user_id();
    $user_tag  = $user_id > 0 ? (string) $user_id : 'anon';

    $ip = wp_audio_reader_maybe_anonymize_ip( wp_audio_reader_get_ip_address(), $settings );
    $ip = $ip ? $sanitize_fragment( $ip, 120 ) : '';

    $status  = 'INFO';
    $action  = 'PLAYBACK_DURATION';

    $user_segment = 'User: ' . ( $user_id > 0 ? '#' . $user_id : 'anon' );
    if ( $session ) {
        $user_segment .= '; Session: ' . $session;
    }

    $page_segment = 'Page: ' . ( $page ? $page : '-' );

    $playback_segment = implode( '; ', array(
        'Type: ' . $mode,
        'Duration: ' . number_format( $duration, 3, '.', '' ),
        'PlayTime: ' . number_format( $playtime, 3, '.', '' )
    ) );

    $notes_parts = array(
        'Client timestamp: ' . ( $client ? $client : '-' ),
        'Trigger: ' . ( $trigger ? $trigger : '-' ),
    );
    $notes_segment = implode( '; ', $notes_parts );

    $ip_segment = 'IP: ' . ( $ip ? $ip : '-' );

    $columns = array(
        $status,
        $action,
        $user_segment,
        $page_segment,
        $playback_segment,
        $notes_segment,
        $ip_segment,
    );

    $line     = sprintf( '[%s] %s', $timestamp, implode( ' | ', $columns ) );
    $written  = file_put_contents( $file, $line . "\n", FILE_APPEND | LOCK_EX );
    if ( false === $written ) {
        $message = __( 'Failed to write to the WP Audio Reader user log file.', 'wp-audio-reader' );
        wp_audio_reader_add_log_notice( $message );
        wp_audio_reader_track_user_log_error_frequency( $settings );

        return new WP_Error( 'write_failed', $message );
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

function wp_audio_reader_parse_playback_log_line( $line ) {
    if ( ! is_string( $line ) ) {
        return null;
    }

    if ( ! preg_match( '/^\[(?P<timestamp>[^\]]+)\]\s+(?P<body>.+)$/', $line, $matches ) ) {
        return null;
    }

    $timestamp = trim( (string) ( $matches['timestamp'] ?? '' ) );
    $body      = isset( $matches['body'] ) ? trim( (string) $matches['body'] ) : '';

    if ( '' === $body ) {
        return null;
    }

    $segments = array_map( 'trim', explode( '|', $body ) );
    if ( count( $segments ) < 7 ) {
        return null;
    }

    $segments = array_pad( $segments, 7, '' );
    list( $status_segment, $action_segment, $user_segment, $page_segment, $playback_segment, $notes_segment, $ip_segment ) = $segments;

    $level = strtoupper( wp_audio_reader_sanitize_user_log_string( $status_segment, 40 ) );
    if ( '' === $level ) {
        $level = 'INFO';
    }

    $event = strtoupper( wp_audio_reader_sanitize_user_log_string( $action_segment, 80 ) );
    if ( '' === $event ) {
        $event = 'PLAYBACK_DURATION';
    }

    $user_clean = wp_audio_reader_sanitize_user_log_string( $user_segment, 200 );
    $user_id    = 0;
    if ( preg_match( '/User:\s*#?(\d+)/i', $user_clean, $user_matches ) ) {
        $user_id = intval( $user_matches[1] );
    }

    $session = '';
    if ( preg_match( '/Session:\s*([^;]+)/i', $user_clean, $session_matches ) ) {
        $session = trim( $session_matches[1] );
    }

    $page_clean = wp_audio_reader_sanitize_user_log_string( $page_segment, 400 );
    $page_url   = '';
    if ( preg_match( '/Page:\s*(.+)$/i', $page_clean, $page_matches ) ) {
        $page_url = esc_url_raw( trim( $page_matches[1] ) );
    }
    if ( '-' === $page_url ) {
        $page_url = '';
    }

    $playback_clean = wp_audio_reader_sanitize_user_log_string( $playback_segment, 400 );
    $mode           = 'mp3';
    if ( preg_match( '/Type:\s*([a-z0-9_\-]+)/i', $playback_clean, $mode_matches ) ) {
        $mode = sanitize_key( $mode_matches[1] );
    }
    if ( '' === $mode ) {
        $mode = 'mp3';
    }

    $duration = 0;
    if ( preg_match( '/Duration:\s*([0-9]+(?:\.[0-9]+)?)/i', $playback_clean, $duration_matches ) ) {
        $duration = floatval( $duration_matches[1] );
    }

    $playtime = 0;
    if ( preg_match( '/PlayTime:\s*([0-9]+(?:\.[0-9]+)?)/i', $playback_clean, $playtime_matches ) ) {
        $playtime = floatval( $playtime_matches[1] );
    }

    $notes_clean = wp_audio_reader_sanitize_user_log_string( $notes_segment, 400 );
    $trigger     = '';
    if ( preg_match( '/Trigger:\s*([^;]+)/i', $notes_clean, $trigger_matches ) ) {
        $trigger = trim( $trigger_matches[1] );
    }

    $client = '';
    if ( preg_match( '/Client(?:\s+timestamp)?:\s*([^;]+)/i', $notes_clean, $client_matches ) ) {
        $client = trim( $client_matches[1] );
    }
    if ( '-' === $trigger ) {
        $trigger = '';
    }
    if ( '-' === $client ) {
        $client = '';
    }

    $ip_clean = wp_audio_reader_sanitize_user_log_string( $ip_segment, 120 );
    $ip       = '';
    if ( preg_match( '/IP:\s*(.+)$/i', $ip_clean, $ip_matches ) ) {
        $ip = trim( $ip_matches[1] );
    }

    $entry = array(
        'timestamp'   => $timestamp,
        'level'       => $level,
        'event'       => $event,
        'entry_kind'  => 'playback',
        'user_id'     => $user_id,
        'user_role'   => '',
        'session'     => $session,
        'playback'    => array(
            'type'     => $mode,
            'duration' => round( $duration, 3 ),
            'playtime' => round( $playtime, 3 ),
        ),
        'details'     => array(),
        'page'        => array(),
        'ip'          => $ip,
    );

    if ( $page_url ) {
        $entry['page']['url'] = $page_url;
    }

    if ( $trigger ) {
        $entry['details']['trigger'] = $trigger;
    }
    if ( $client ) {
        $entry['details']['client_timestamp'] = $client;
    }

    if ( 0 === $user_id ) {
        $entry['user_label'] = __( 'Anonymous listener', 'wp-audio-reader' );
        if ( '' !== $user_clean ) {
            if ( preg_match( '/User:\s*([^;]+)/i', $user_clean, $user_label_matches ) ) {
                $label_candidate = trim( str_replace( array( 'User:', '#' ), '', $user_label_matches[1] ) );
                if ( '' !== $label_candidate && ! is_numeric( $label_candidate ) ) {
                    $entry['user_label'] = $label_candidate;
                }
            }
        }
    } else {
        $entry['user_label'] = sprintf( __( 'User #%d', 'wp-audio-reader' ), $user_id );
    }

    return $entry;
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
        'entry_type' => '',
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

    $user_filter       = trim( (string) $args['user'] );
    $level_filter      = strtoupper( trim( (string) $args['level'] ) );
    $event_filter      = trim( (string) $args['event'] );
    $type_filter       = strtolower( trim( (string) $args['type'] ) );
    $entry_type_filter = strtolower( trim( (string) $args['entry_type'] ) );
    $page_filter       = trim( (string) $args['page_url'] );
    $start_filter = $args['start_date'] ? strtotime( $args['start_date'] . ' 00:00:00' ) : null;
    $end_filter   = $args['end_date'] ? strtotime( $args['end_date'] . ' 23:59:59' ) : null;

    $entries     = array();
    $users       = array();
    $events      = array();
    $types       = array();
    $levels      = array();
    $entry_types = array();
    $matched   = 0;
    $collected = 0;
    $total     = 0;

    foreach ( $lines as $raw ) {
        $trimmed_line = trim( (string) $raw );
        if ( '' === $trimmed_line ) {
            continue;
        }

        $normalized_line = ltrim( $trimmed_line );
        if ( '' === $normalized_line ) {
            continue;
        }

        if ( 0 === strpos( $normalized_line, '#' ) ) {
            continue;
        }

        $decoded    = json_decode( $raw, true );
        $entry_kind = 'event';
        if ( ! is_array( $decoded ) ) {
            $parsed = wp_audio_reader_parse_playback_log_line( $raw );
            if ( $parsed ) {
                $decoded    = $parsed;
                $entry_kind = 'playback';
            } else {
                $quarantined = wp_audio_reader_quarantine_user_log( $file, __( 'invalid JSON entry detected', 'wp-audio-reader' ), $settings );
                if ( $quarantined ) {
                    wp_audio_reader_write_admin_log( 'QUARANTINE', __( 'User Logs', 'wp-audio-reader' ), basename( $file ), 'active', basename( $quarantined ), 'warning', $settings, true );
                }
                break;
            }
        } else {
            $entry_kind = strtolower( (string) ( $decoded['entry_kind'] ?? 'event' ) );
        }

        if ( '' === $entry_kind ) {
            $entry_kind = 'event';
        }

        $decoded['entry_kind'] = $entry_kind;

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

        if ( $entry_level ) {
            $levels[ $entry_level ] = $entry_level;
        }

        $entry_event = (string) ( $decoded['event'] ?? '' );
        if ( $event_filter && false === stripos( $entry_event, $event_filter ) ) {
            continue;
        }

        $entry_kind_lower = strtolower( (string) ( $decoded['entry_kind'] ?? 'event' ) );
        if ( '' !== $entry_type_filter && $entry_kind_lower !== $entry_type_filter ) {
            continue;
        }

        if ( '' !== $entry_kind_lower ) {
            $entry_types[ $entry_kind_lower ] = $entry_kind_lower;
        }

        if ( '' !== $type_filter ) {
            $event_name = strtoupper( (string) ( $decoded['event'] ?? '' ) );
            if ( 'duration' === $type_filter ) {
                if ( 'PLAYBACK_DURATION' !== $event_name ) {
                    continue;
                }
            } else {
                $entry_type = strtolower( (string) ( $decoded['playback']['type'] ?? '' ) );
                if ( $entry_type !== $type_filter ) {
                    continue;
                }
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
        if ( 'PLAYBACK_DURATION' === strtoupper( (string) ( $decoded['event'] ?? '' ) ) ) {
            $types['duration'] = 'duration';
        }
    }

    return array(
        'entries' => $entries,
        'users'   => array_values( $users ),
        'events'  => array_values( $events ),
        'types'   => array_values( array_unique( $types ) ),
        'levels'  => array_values( $levels ),
        'file'        => $file,
        'matched'     => $matched,
        'total'       => $total,
        'has_more'    => ( $matched > ( $offset + $collected ) ),
        'entry_types' => array_values( array_unique( $entry_types ) ),
    );
}

function wp_audio_reader_prepare_user_log_status( $settings = null ) {
    $settings = $settings ? $settings : wp_audio_reader_get_user_log_settings();

    if ( ! empty( $settings['enabled'] ) ) {
        $initialization = wp_audio_reader_maybe_initialize_user_log_file( $settings );
        if ( is_wp_error( $initialization ) ) {
            wp_audio_reader_add_log_notice( $initialization->get_error_message(), 'error' );
        }
    }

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

    if ( function_exists( 'wp_audio_reader_should_skip_settings_context' ) && wp_audio_reader_should_skip_settings_context( 'user_logs' ) ) {
        return;
    }

    $log_settings = wp_audio_reader_get_log_settings();

    wp_audio_reader_log_option_changes(
        $old_value,
        $value,
        'user_logs',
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

    $payload = isset( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : '';
    if ( '' === $payload ) {
        wp_send_json_error( array( 'message' => __( 'Missing payload.', 'wp-audio-reader' ) ), 400 );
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

function wp_audio_reader_handle_playback_log_ajax() {
    $settings = wp_audio_reader_get_user_log_settings();

    if ( empty( $settings['enabled'] ) ) {
        wp_send_json_success( array( 'logged' => false ) );
    }

    check_ajax_referer( 'wp_audio_reader_userlog', 'nonce' );

    $mode     = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : '';
    $duration = isset( $_POST['duration'] ) ? floatval( wp_unslash( $_POST['duration'] ) ) : 0;
    $page     = isset( $_POST['page'] ) ? wp_unslash( $_POST['page'] ) : '';
    $trigger  = isset( $_POST['trigger'] ) ? wp_unslash( $_POST['trigger'] ) : '';
    $client   = isset( $_POST['client_ts'] ) ? wp_unslash( $_POST['client_ts'] ) : '';
    if ( '' === $client ) {
        $client = isset( $_POST['timestamp'] ) ? wp_unslash( $_POST['timestamp'] ) : '';
    }
    $playtime = isset( $_POST['playtime'] ) ? floatval( wp_unslash( $_POST['playtime'] ) ) : 0;
    $session  = isset( $_POST['session'] ) ? wp_unslash( $_POST['session'] ) : '';

    if ( $duration <= 0 || $playtime <= 0 ) {
        wp_send_json_success( array( 'logged' => false ) );
    }

    $result = wp_audio_reader_append_playback_log_entry(
        array(
            'mode'      => $mode,
            'duration'  => $duration,
            'page'      => $page,
            'trigger'   => $trigger,
            'client_ts' => $client,
            'playtime'  => $playtime,
            'session'   => $session,
            'user_id'   => get_current_user_id(),
        ),
        $settings
    );

    if ( is_wp_error( $result ) ) {
        wp_send_json_error( array( 'message' => $result->get_error_message() ) );
    }

    wp_send_json_success( array( 'logged' => (bool) $result ) );
}

add_action( 'wp_ajax_' . WP_AUDIO_READER_USER_LOG_PLAYBACK_ACTION, 'wp_audio_reader_handle_playback_log_ajax' );
add_action( 'wp_ajax_nopriv_' . WP_AUDIO_READER_USER_LOG_PLAYBACK_ACTION, 'wp_audio_reader_handle_playback_log_ajax' );

function wp_audio_reader_get_user_log_frontend_config() {
    $settings = wp_audio_reader_get_user_log_settings();
    $user_id  = get_current_user_id();
    $user     = $user_id ? get_userdata( $user_id ) : null;
    $has_player = ! empty( $GLOBALS['wp_audio_reader_has_player'] );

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
        'enabled'        => ( ! empty( $settings['enabled'] ) && $has_player ),
        'playbackEnabled'=> ( ! empty( $settings['enabled'] ) && $has_player ),
        'level'          => strtoupper( $settings['log_level'] ?? WP_AUDIO_READER_USER_LOG_DEFAULT_LEVEL ),
        'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
        'nonce'          => wp_create_nonce( 'wp_audio_reader_user_log' ),
        'action'         => WP_AUDIO_READER_USER_LOG_EVENT_ACTION,
        'playbackAction' => WP_AUDIO_READER_USER_LOG_PLAYBACK_ACTION,
        'playbackNonce'  => wp_create_nonce( 'wp_audio_reader_userlog' ),
        'version'        => WP_AUDIO_READER_VERSION,
        'playerSelector' => '.wp-audio-reader, .war-float',
        'hasPlayer'      => $has_player,
        'user'         => array(
            'id'    => $user_id,
            'label' => $user_label,
            'role'  => $user_role,
        ),
        'gdprMask'     => ! empty( $settings['anonymize_ip'] ),
        'errorLimit'   => intval( $settings['error_threshold'] ),
    );
}
