<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WP_AUDIO_READER_LOG_SETTINGS_OPTION', 'wp_audio_reader_log_settings' );
define( 'WP_AUDIO_READER_LOG_STATE_OPTION', 'wp_audio_reader_log_state' );

function wp_audio_reader_get_default_log_directory() {
    $uploads = wp_get_upload_dir();
    if ( ! empty( $uploads['basedir'] ) ) {
        $dir = wp_normalize_path( trailingslashit( $uploads['basedir'] ) . 'wp-audio-reader' );
    } else {
        $dir = wp_normalize_path( WP_AUDIO_READER_PATH . 'logs' );
    }

    return untrailingslashit( $dir );
}

function wp_audio_reader_get_default_log_settings() {
    return array(
        'enabled'           => 1,
        'directory'         => wp_audio_reader_get_default_log_directory(),
        'max_size_mb'       => 5,
        'retention_months'  => 2,
        'anonymize_ip'      => 0,
        'email_alert'       => 0,
    );
}

function wp_audio_reader_sanitize_log_directory( $path ) {
    $path = is_string( $path ) ? trim( $path ) : '';
    if ( '' === $path ) {
        return '';
    }

    $path = wp_normalize_path( $path );
    $path = untrailingslashit( $path );

    if ( false !== strpos( $path, '..' ) ) {
        return '';
    }

    $uploads = wp_get_upload_dir();
    $allowed = array();

    if ( ! empty( $uploads['basedir'] ) ) {
        $allowed[] = wp_normalize_path( $uploads['basedir'] );
    }

    $allowed[] = wp_normalize_path( WP_AUDIO_READER_PATH );

    foreach ( $allowed as $base ) {
        $base = untrailingslashit( $base );
        if ( 0 === strpos( $path, $base ) ) {
            return $path;
        }
    }

    return '';
}

function wp_audio_reader_get_log_settings() {
    $stored   = get_option( WP_AUDIO_READER_LOG_SETTINGS_OPTION, array() );
    $defaults = wp_audio_reader_get_default_log_settings();
    $settings = is_array( $stored ) ? wp_parse_args( $stored, $defaults ) : $defaults;

    $settings['enabled'] = ! empty( $settings['enabled'] ) ? 1 : 0;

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

    $settings['anonymize_ip'] = ! empty( $settings['anonymize_ip'] ) ? 1 : 0;
    $settings['email_alert']  = ! empty( $settings['email_alert'] ) ? 1 : 0;

    return $settings;
}

function wp_audio_reader_sanitize_log_settings( $input ) {
    $defaults = wp_audio_reader_get_default_log_settings();
    $output   = array();

    $output['enabled'] = ! empty( $input['enabled'] ) ? 1 : 0;

    $directory = isset( $input['directory'] ) ? $input['directory'] : '';
    $sanitized = wp_audio_reader_sanitize_log_directory( $directory );
    $output['directory'] = '' !== $sanitized ? $sanitized : $defaults['directory'];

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

    $output['anonymize_ip'] = ! empty( $input['anonymize_ip'] ) ? 1 : 0;
    $output['email_alert']  = ! empty( $input['email_alert'] ) ? 1 : 0;

    return $output;
}

function wp_audio_reader_resolve_log_directory( $settings = null ) {
    if ( null === $settings ) {
        $settings = wp_audio_reader_get_log_settings();
    }

    $dir = isset( $settings['directory'] ) ? $settings['directory'] : '';
    if ( '' === $dir ) {
        $dir = wp_audio_reader_get_default_log_directory();
    }

    return untrailingslashit( $dir );
}

function wp_audio_reader_get_log_file_path( $timestamp = null, $settings = null ) {
    if ( null === $timestamp ) {
        $timestamp = current_time( 'timestamp' );
    }

    $directory = wp_audio_reader_resolve_log_directory( $settings );
    $filename  = 'wp-audio-reader-adminlog-' . wp_date( 'Y-m', $timestamp ) . '.txt';

    return trailingslashit( $directory ) . $filename;
}

function wp_audio_reader_escape_log_segment( $value ) {
    if ( is_bool( $value ) ) {
        $value = $value ? '1' : '0';
    } elseif ( is_array( $value ) || is_object( $value ) ) {
        $value = wp_json_encode( $value );
    }

    $value = (string) $value;
    $value = wp_strip_all_tags( $value );
    $value = str_replace( array( '\r', '\n', '|' ), array( ' ', ' ', '¦' ), $value );

    return trim( $value );
}

function wp_audio_reader_assess_admin_log_line( $raw ) {
    $raw_string = (string) $raw;

    if ( '' === trim( $raw_string ) ) {
        return array(
            'valid'  => true,
            'status' => 'empty',
            'reason' => '',
        );
    }

    $normalized = preg_replace( '/^\xEF\xBB\xBF/u', '', $raw_string );
    $normalized = str_replace( array( "\r\n", "\r" ), "\n", $normalized );
    $normalized = trim( $normalized, "\n" );

    if ( '' === $normalized ) {
        return array(
            'valid'  => true,
            'status' => 'empty',
            'reason' => '',
        );
    }

    if ( preg_match( '/<script|<\/script|\bjavascript:/i', $normalized ) ) {
        return array(
            'valid'  => false,
            'status' => 'corrupt',
            'reason' => __( 'script tag detected', 'wp-audio-reader' ),
        );
    }

    $parts = explode( '|', $normalized );
    if ( count( $parts ) < 6 ) {
        return array(
            'valid'  => false,
            'status' => 'incomplete',
            'reason' => __( 'incomplete log entry', 'wp-audio-reader' ),
        );
    }

    $timestamp_segment = trim( $parts[0] );
    $timestamp_segment = trim( $timestamp_segment, " \t\n\r\0\x0B[]" );
    if ( '' === $timestamp_segment || false === strtotime( $timestamp_segment ) ) {
        return array(
            'valid'  => false,
            'status' => 'invalid_timestamp',
            'reason' => __( 'invalid timestamp', 'wp-audio-reader' ),
        );
    }

    return array(
        'valid'  => true,
        'status' => 'valid',
        'reason' => '',
    );
}

function wp_audio_reader_is_valid_admin_log_line( $raw ) {
    $assessment = wp_audio_reader_assess_admin_log_line( $raw );

    return ! empty( $assessment['valid'] );
}

function wp_audio_reader_quarantine_log_file( $file, $reason, $settings = null ) {
    if ( '' === $file || ! file_exists( $file ) ) {
        return false;
    }

    $dir = dirname( $file );
    $name = basename( $file );
    $suffix = '.quarantine-' . gmdate( 'Ymd-His' );
    $quarantined = trailingslashit( $dir ) . $name . $suffix;

    if ( ! @rename( $file, $quarantined ) ) {
        return false;
    }

    $message = sprintf(
        __( 'Admin log file %1$s moved to quarantine (%2$s). A fresh log file was created and the quarantined copy remains in the same directory for review.', 'wp-audio-reader' ),
        $name,
        $reason
    );

    wp_audio_reader_add_log_notice( $message, 'error' );
    wp_audio_reader_maybe_send_log_email( 'corruption', __( 'WP Audio Reader admin log quarantined', 'wp-audio-reader' ), $message, $settings );

    wp_audio_reader_recreate_log_file( $file, $settings );

    return $quarantined;
}

function wp_audio_reader_recreate_log_file( $file, $settings = null ) {
    if ( null === $settings ) {
        $settings = wp_audio_reader_get_log_settings();
    }

    $dir = dirname( $file );
    if ( ! wp_audio_reader_ensure_log_directory( $dir, $settings ) ) {
        return false;
    }

    if ( ! file_exists( $file ) ) {
        @touch( $file );
    }

    if ( file_exists( $file ) && is_writable( dirname( $file ) ) ) {
        @chmod( $file, 0644 );
    }

    if ( ! file_exists( $file ) ) {
        return false;
    }

    $message = __( 'Log file recreated after quarantine (no corruption detected).', 'wp-audio-reader' );

    wp_audio_reader_write_admin_log(
        'LOG_RESET',
        'logs',
        __( 'status', 'wp-audio-reader' ),
        __( 'quarantine', 'wp-audio-reader' ),
        $message,
        'info',
        $settings,
        true
    );

    return true;
}

function wp_audio_reader_format_log_value( $value ) {
    if ( is_array( $value ) || is_object( $value ) ) {
        $formatted = wp_json_encode( $value );
    } elseif ( is_bool( $value ) ) {
        $formatted = $value ? '1' : '0';
    } elseif ( null === $value ) {
        $formatted = '∅';
    } else {
        $formatted = (string) $value;
    }

    if ( '' === trim( $formatted ) ) {
        $formatted = '∅';
    }

    return $formatted;
}

function wp_audio_reader_log_values_equal( $a, $b ) {
    if ( $a === $b ) {
        return true;
    }

    return wp_json_encode( $a ) === wp_json_encode( $b );
}

function wp_audio_reader_get_ip_address() {
    $keys = array( 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );

    foreach ( $keys as $key ) {
        if ( empty( $_SERVER[ $key ] ) ) {
            continue;
        }

        $value = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
        if ( 'HTTP_X_FORWARDED_FOR' === $key && false !== strpos( $value, ',' ) ) {
            $parts = explode( ',', $value );
            $value = trim( $parts[0] );
        }

        if ( '' !== $value ) {
            return $value;
        }
    }

    return '0.0.0.0';
}

function wp_audio_reader_maybe_anonymize_ip( $ip, $settings = null ) {
    if ( null === $settings ) {
        $settings = wp_audio_reader_get_log_settings();
    }

    if ( empty( $settings['anonymize_ip'] ) || '' === $ip ) {
        return $ip;
    }

    if ( false !== strpos( $ip, ':' ) ) {
        $segments = explode( ':', $ip );
        $segments = array_slice( $segments, 0, 4 );
        $segments[] = 'xxxx';
        return implode( ':', $segments );
    }

    $parts = explode( '.', $ip );
    if ( 4 === count( $parts ) ) {
        $parts[3] = 'xxx';
        return implode( '.', $parts );
    }

    return substr( $ip, 0, max( 0, strlen( $ip ) - 3 ) ) . 'xxx';
}

function wp_audio_reader_detect_suspicious_pattern( $value ) {
    if ( is_array( $value ) || is_object( $value ) ) {
        $value = wp_json_encode( $value );
    }

    $value = strtolower( (string) $value );
    if ( '' === $value ) {
        return '';
    }

    $patterns = array(
        '<script',
        '</script',
        'javascript:',
        '../',
        '..\\',
        'drop table',
        'union select',
        'insert into',
        'delete from',
        'sleep(',
        '--',
        '/*',
        '<?php',
    );

    foreach ( $patterns as $pattern ) {
        if ( false !== strpos( $value, $pattern ) ) {
            return $pattern;
        }
    }

    return '';
}

function wp_audio_reader_handle_suspicious_pattern( $context, $field, $pattern, $settings = null ) {
    if ( null === $settings ) {
        $settings = wp_audio_reader_get_log_settings();
    }

    $message = sprintf(
        __( 'Suspicious input detected for %1$s → %2$s (pattern: %3$s).', 'wp-audio-reader' ),
        $context,
        $field,
        $pattern
    );

    wp_audio_reader_add_log_notice( $message, 'warning' );
    wp_audio_reader_maybe_send_log_email( 'security', __( 'WP Audio Reader security alert', 'wp-audio-reader' ), $message, $settings );
    wp_audio_reader_write_admin_log( 'SECURITY_ALERT', $context, $field, $pattern, $pattern, 'warning', $settings, true );
}

function wp_audio_reader_update_log_state( $updates, $merge = true ) {
    $state = get_option( WP_AUDIO_READER_LOG_STATE_OPTION, array() );
    if ( ! is_array( $state ) ) {
        $state = array();
    }

    if ( $merge ) {
        $state = array_merge( $state, $updates );
    } else {
        $state = $updates;
    }

    update_option( WP_AUDIO_READER_LOG_STATE_OPTION, $state );

    return $state;
}

function wp_audio_reader_add_log_notice( $message, $type = 'error' ) {
    $state = get_option( WP_AUDIO_READER_LOG_STATE_OPTION, array() );
    if ( ! is_array( $state ) ) {
        $state = array();
    }

    if ( empty( $state['notices'] ) || ! is_array( $state['notices'] ) ) {
        $state['notices'] = array();
    }

    $state['notices'][] = array(
        'message' => $message,
        'type'    => $type,
    );

    update_option( WP_AUDIO_READER_LOG_STATE_OPTION, $state );
}

function wp_audio_reader_output_log_notices() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $state = get_option( WP_AUDIO_READER_LOG_STATE_OPTION, array() );
    if ( empty( $state['notices'] ) || ! is_array( $state['notices'] ) ) {
        return;
    }

    foreach ( $state['notices'] as $notice ) {
        $type = isset( $notice['type'] ) ? $notice['type'] : 'info';
        printf(
            '<div class="notice notice-%1$s"><p>%2$s</p></div>',
            esc_attr( $type ),
            esc_html( $notice['message'] )
        );
    }

    $state['notices'] = array();
    update_option( WP_AUDIO_READER_LOG_STATE_OPTION, $state );
}

function wp_audio_reader_maybe_send_log_email( $topic, $subject, $message, $settings = null ) {
    if ( null === $settings ) {
        $settings = wp_audio_reader_get_log_settings();
    }

    if ( empty( $settings['email_alert'] ) ) {
        return;
    }

    $state = get_option( WP_AUDIO_READER_LOG_STATE_OPTION, array() );
    if ( ! is_array( $state ) ) {
        $state = array();
    }

    $topic_key = sanitize_key( $topic );
    $delay     = HOUR_IN_SECONDS;
    $now       = current_time( 'timestamp' );
    $migrated  = false;

    if ( empty( $state['email_windows'] ) || ! is_array( $state['email_windows'] ) ) {
        $state['email_windows'] = array();
    }

    $legacy_key = 'email_' . $topic_key;
    if ( isset( $state[ $legacy_key ] ) && ! isset( $state['email_windows'][ $topic_key ] ) ) {
        $state['email_windows'][ $topic_key ] = intval( $state[ $legacy_key ] ) + $delay;
        unset( $state[ $legacy_key ] );
        $migrated = true;
    }

    if ( $migrated ) {
        update_option( WP_AUDIO_READER_LOG_STATE_OPTION, $state );
    }

    $next_allowed = isset( $state['email_windows'][ $topic_key ] ) ? intval( $state['email_windows'][ $topic_key ] ) : 0;
    if ( $next_allowed > $now ) {
        return;
    }

    $sent = wp_mail( get_option( 'admin_email' ), $subject, $message );
    if ( $sent ) {
        $state['email_windows'][ $topic_key ] = $now + $delay;
        update_option( WP_AUDIO_READER_LOG_STATE_OPTION, $state );
    }
}

function wp_audio_reader_ensure_log_directory( $dir, $settings = null ) {
    if ( ! wp_mkdir_p( $dir ) ) {
        $message = __( 'WP Audio Reader could not create the admin log directory.', 'wp-audio-reader' );
        wp_audio_reader_add_log_notice( $message );
        wp_audio_reader_maybe_send_log_email( 'directory', __( 'WP Audio Reader admin log error', 'wp-audio-reader' ), $message, $settings );
        return false;
    }

    $htaccess = trailingslashit( $dir ) . '.htaccess';
    if ( file_exists( $htaccess ) ) {
        @unlink( $htaccess );
    }

    return true;
}

function wp_audio_reader_human_size( $bytes ) {
    $bytes = max( 0, (float) $bytes );
    if ( $bytes < 1024 ) {
        return sprintf( _n( '%s byte', '%s bytes', $bytes, 'wp-audio-reader' ), number_format_i18n( $bytes ) );
    }

    $units = array( 'KB', 'MB', 'GB', 'TB' );
    $power = floor( ( $bytes ? log( $bytes ) : 0 ) / log( 1024 ) );
    $power = min( $power, count( $units ) );

    $value = $bytes / pow( 1024, $power );

    return sprintf( '%s %s', number_format_i18n( $value, 2 ), $units[ $power - 1 ] );
}

function wp_audio_reader_cleanup_old_logs( $settings = null, $manual = false ) {
    if ( null === $settings ) {
        $settings = wp_audio_reader_get_log_settings();
    }

    $retention = isset( $settings['retention_months'] ) ? intval( $settings['retention_months'] ) : 0;
    if ( $retention <= 0 ) {
        return array();
    }

    $dir = wp_audio_reader_resolve_log_directory( $settings );
    if ( ! is_dir( $dir ) ) {
        return array();
    }

    $pattern = trailingslashit( $dir ) . 'wp-audio-reader-adminlog-*.txt';
    $files   = glob( $pattern );
    $deleted = array();

    if ( empty( $files ) ) {
        return $deleted;
    }

    $cutoff = strtotime( sprintf( '-%d months', $retention ), strtotime( wp_date( 'Y-m-01' ) ) );

    foreach ( $files as $file ) {
        if ( ! preg_match( '/adminlog-(\d{4})-(\d{2})\.txt$/', $file, $matches ) ) {
            continue;
        }

        $file_time = strtotime( $matches[1] . '-' . $matches[2] . '-01 00:00:00' );
        if ( false === $file_time ) {
            continue;
        }

        if ( $file_time < $cutoff ) {
            if ( @unlink( $file ) ) {
                $deleted[] = basename( $file );
            } else {
                wp_audio_reader_add_log_notice( sprintf( __( 'Failed to delete admin log file: %s', 'wp-audio-reader' ), basename( $file ) ), 'warning' );
            }
        }
    }

    if ( $manual && ! empty( $deleted ) ) {
        wp_audio_reader_add_log_notice( sprintf( __( 'Deleted %d old admin log file(s).', 'wp-audio-reader' ), count( $deleted ) ), 'success' );
    }

    return $deleted;
}

function wp_audio_reader_write_admin_log( $action, $context, $field, $old, $new, $result = 'success', $settings = null, $force = false ) {
    $settings = $settings ? $settings : wp_audio_reader_get_log_settings();
    if ( empty( $settings['enabled'] ) && ! $force ) {
        return false;
    }

    $dir = wp_audio_reader_resolve_log_directory( $settings );
    if ( ! wp_audio_reader_ensure_log_directory( $dir, $settings ) ) {
        return false;
    }

    $file = wp_audio_reader_get_log_file_path( null, $settings );
    if ( ! file_exists( $file ) ) {
        @touch( $file );
        @chmod( $file, 0644 );
    }
    $max_bytes = (float) $settings['max_size_mb'] * MB_IN_BYTES;
    if ( $max_bytes > 0 && file_exists( $file ) && filesize( $file ) >= $max_bytes ) {
        $message = sprintf( __( 'Admin log file reached the configured size limit (%s).', 'wp-audio-reader' ), wp_audio_reader_human_size( $max_bytes ) );
        wp_audio_reader_add_log_notice( $message, 'warning' );
        wp_audio_reader_maybe_send_log_email( 'size', __( 'WP Audio Reader admin log limit reached', 'wp-audio-reader' ), $message, $settings );
        if ( ! $force ) {
            return false;
        }
    }

    $user = wp_get_current_user();
    $user_id = $user ? intval( $user->ID ) : 0;
    $user_name = $user && $user->exists() ? $user->display_name : 'system';
    if ( '' === trim( $user_name ) ) {
        $user_name = $user && ! empty( $user->user_login ) ? $user->user_login : 'system';
    }

    $role_list = array();
    if ( $user && $user->exists() && ! empty( $user->roles ) && is_array( $user->roles ) ) {
        foreach ( $user->roles as $role ) {
            $sanitized_role = sanitize_key( $role );
            if ( '' !== $sanitized_role ) {
                $role_list[] = $sanitized_role;
            }
        }
    }

    $user_roles = $role_list ? implode( ',', $role_list ) : ( $user_id ? 'logged-in' : 'system' );

    $ip = wp_audio_reader_maybe_anonymize_ip( wp_audio_reader_get_ip_address(), $settings );
    $timestamp = wp_date( 'Y-m-d H:i:s', current_time( 'timestamp' ) );
    $change = wp_audio_reader_format_log_value( $old ) . ' => ' . wp_audio_reader_format_log_value( $new );
    $parts = array(
        '[' . $timestamp . ']',
        sprintf( '%s(ID:%d)', $user_name, $user_id ),
        strtoupper( $action ),
        $context,
        $field,
        $change,
        strtolower( $result ),
        'ROLE:' . $user_roles,
        'IP:' . $ip,
    );

    $line = implode( '|', array_map( 'wp_audio_reader_escape_log_segment', $parts ) ) . "\n";

    $written = file_put_contents( $file, $line, FILE_APPEND | LOCK_EX );
    if ( false === $written ) {
        $message = __( 'Failed to write to the WP Audio Reader admin log file.', 'wp-audio-reader' );
        wp_audio_reader_add_log_notice( $message );
        wp_audio_reader_maybe_send_log_email( 'write', __( 'WP Audio Reader admin log error', 'wp-audio-reader' ), $message, $settings );
        return false;
    }

    wp_audio_reader_cleanup_old_logs( $settings );

    return true;
}

function wp_audio_reader_parse_log_line( $raw ) {
    $raw = (string) $raw;
    $raw = preg_replace( '/^\xEF\xBB\xBF/u', '', $raw );
    $raw = trim( $raw );
    if ( '' === $raw ) {
        return null;
    }

    $segments = array_map( 'trim', explode( '|', $raw ) );
    if ( empty( $segments ) ) {
        return null;
    }

    $timestamp_raw = array_shift( $segments );
    $timestamp     = trim( $timestamp_raw, '[]' );
    if ( '' === $timestamp ) {
        $timestamp = $timestamp_raw;
    }

    $ip_value   = '';
    $role_value = '';

    while ( ! empty( $segments ) ) {
        $last = trim( (string) end( $segments ) );
        if ( '' === $last ) {
            array_pop( $segments );
            continue;
        }

        if ( stripos( $last, 'ROLE:' ) === 0 ) {
            $role_value = trim( substr( $last, 5 ) );
            array_pop( $segments );
            continue;
        }

        if ( stripos( $last, 'IP:' ) === 0 ) {
            $ip_value = trim( substr( $last, 3 ) );
            array_pop( $segments );
            continue;
        }

        break;
    }

    $user    = array_shift( $segments ) ?? '';
    $action  = array_shift( $segments ) ?? '';
    $context = array_shift( $segments ) ?? '';
    $field   = array_shift( $segments ) ?? '';
    $change  = array_shift( $segments ) ?? '';
    $result  = array_shift( $segments ) ?? '';

    foreach ( $segments as $segment ) {
        if ( '' === $role_value && stripos( $segment, 'ROLE:' ) === 0 ) {
            $role_value = trim( substr( $segment, 5 ) );
            continue;
        }
        if ( '' === $ip_value && stripos( $segment, 'IP:' ) === 0 ) {
            $ip_value = trim( substr( $segment, 3 ) );
            continue;
        }
        if ( '' === $change && ( false !== strpos( $segment, '→' ) || false !== strpos( $segment, '->' ) ) ) {
            $change = $segment;
            continue;
        }
        if ( '' === $result && preg_match( '/^(success|warning|error|info)$/i', $segment ) ) {
            $result = $segment;
            continue;
        }
        if ( '' === $change ) {
            $change = $segment;
            continue;
        }
    }

    if ( '' === $role_value ) {
        $role_value = __( 'system', 'wp-audio-reader' );
    }

    if ( '' === $ip_value && preg_match( '/\b\d{1,3}(?:\.\d{1,3}){3}\b/', end( $segments ) ?: '' ) ) {
        $candidate = trim( end( $segments ) );
        if ( stripos( $candidate, 'ROLE:' ) !== 0 && stripos( $candidate, 'IP:' ) !== 0 ) {
            $ip_value = $candidate;
        }
    }

    if ( '' === $result ) {
        $result = 'success';
    }

    $result = strtolower( trim( $result ) );
    if ( '' === $change ) {
        $change = '';
    }

    if ( false === strpos( $change, '→' ) && false !== strpos( $change, '->' ) ) {
        $change = str_replace( '->', '→', $change );
    }

    $entry = array(
        'timestamp'      => $timestamp,
        'user'           => $user,
        'action'         => $action,
        'context'        => $context,
        'field'          => $field,
        'change'         => $change,
        'result'         => $result,
        'role'           => $role_value,
        'ip'             => $ip_value,
        'raw'            => $raw,
    );

    if ( preg_match( '/^(.*)\(ID:(\d+)\)$/', $entry['user'], $matches ) ) {
        $entry['user_name'] = trim( $matches[1] );
        $entry['user_id']   = intval( $matches[2] );
    } else {
        $entry['user_name'] = trim( $entry['user'] );
        $entry['user_id']   = 0;
    }

    $entry['status'] = in_array( $entry['result'], array( 'success', 'warning', 'error' ), true )
        ? $entry['result']
        : 'success';

    $entry['timestamp_unix'] = strtotime( $entry['timestamp'] );

    return $entry;
}

function wp_audio_reader_query_log_entries( $args = array(), $settings = null ) {
    $settings = $settings ? $settings : wp_audio_reader_get_log_settings();

    $defaults = array(
        'file'       => '',
        'limit'      => 200,
        'order'      => 'desc',
        'user'       => '',
        'event'      => '',
        'keyword'    => '',
        'status'     => '',
        'start_date' => '',
        'end_date'   => '',
        'page'       => 1,
        'per_page'   => 10,
    );
    $args = wp_parse_args( $args, $defaults );

    $file = wp_audio_reader_resolve_log_file_by_name( $args['file'], $settings );
    if ( '' === $file || ! file_exists( $file ) ) {
        return array(
            'entries' => array(),
            'users'   => array(),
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

    if ( 'asc' === strtolower( $args['order'] ) ) {
        // keep ascending order
    } else {
        $lines = array_reverse( $lines );
    }

    $per_page     = isset( $args['per_page'] ) ? intval( $args['per_page'] ) : 0;
    if ( $per_page <= 0 ) {
        $per_page = intval( $args['limit'] );
    }
    $per_page = max( 10, min( 1000, $per_page ) );
    $page     = max( 1, intval( $args['page'] ) );
    $offset   = ( $page - 1 ) * $per_page;

    $user_filter   = trim( (string) $args['user'] );
    $event_filter  = strtoupper( trim( (string) $args['event'] ) );
    $keyword       = trim( (string) $args['keyword'] );
    $status_filter = strtolower( trim( (string) $args['status'] ) );
    $start_filter  = $args['start_date'] ? strtotime( $args['start_date'] . ' 00:00:00' ) : null;
    $end_filter    = $args['end_date'] ? strtotime( $args['end_date'] . ' 23:59:59' ) : null;

    $entries      = array();
    $users        = array();
    $events       = array();
    $statuses     = array();
    $matched      = 0;
    $collected    = 0;

    $line_count = count( $lines );

    foreach ( $lines as $index => $raw ) {
        $assessment = wp_audio_reader_assess_admin_log_line( $raw );
        if ( empty( $assessment['valid'] ) ) {
            if ( 'incomplete' === ( $assessment['status'] ?? '' ) && $index === ( $line_count - 1 ) ) {
                wp_audio_reader_add_log_notice(
                    sprintf(
                        __( 'Skipped incomplete trailing admin log entry while reading %s.', 'wp-audio-reader' ),
                        basename( $file )
                    ),
                    'warning'
                );
                continue;
            }

            $reason = $assessment['reason'] ?? '';
            if ( '' === $reason ) {
                $reason = __( 'corrupted entry detected', 'wp-audio-reader' );
            }

            $quarantined = wp_audio_reader_quarantine_log_file( $file, $reason, $settings );
            if ( $quarantined ) {
                wp_audio_reader_write_admin_log( 'QUARANTINE', 'logs', basename( $file ), __( 'active', 'wp-audio-reader' ), basename( $quarantined ), 'warning', $settings, true );
            }
            break;
        }

        $entry = wp_audio_reader_parse_log_line( $raw );
        if ( null === $entry ) {
            continue;
        }

        if ( '' !== $entry['user_name'] ) {
            $users[ $entry['user_name'] ] = $entry['user_name'];
        }

        if ( '' !== $entry['action'] ) {
            $events[ strtoupper( $entry['action'] ) ] = $entry['action'];
        }

        if ( '' !== $entry['status'] ) {
            $status_key                  = sanitize_key( $entry['status'] );
            $statuses[ $status_key ]     = $status_key;
        }

        if ( $user_filter && false === stripos( $entry['user'], $user_filter ) ) {
            continue;
        }

        if ( $event_filter && strtoupper( $entry['action'] ) !== $event_filter ) {
            continue;
        }

        if ( $status_filter && sanitize_key( $entry['status'] ) !== $status_filter ) {
            continue;
        }

        if ( $keyword && false === stripos( $entry['raw'], $keyword ) ) {
            continue;
        }

        if ( null !== $start_filter || null !== $end_filter ) {
            $timestamp = $entry['timestamp_unix'];
            if ( false === $timestamp ) {
                continue;
            }
            if ( null !== $start_filter && $timestamp < $start_filter ) {
                continue;
            }
            if ( null !== $end_filter && $timestamp > $end_filter ) {
                continue;
            }
        }

        $matched++;

        if ( $matched <= $offset ) {
            continue;
        }

        if ( $collected < $per_page ) {
            $entries[] = $entry;
            $collected++;
        }
    }

    $users   = array_values( $users );
    $events  = array_values( $events );
    $statuses = array_values( $statuses );

    sort( $users, SORT_NATURAL | SORT_FLAG_CASE );
    sort( $events, SORT_NATURAL | SORT_FLAG_CASE );
    sort( $statuses, SORT_NATURAL | SORT_FLAG_CASE );

    return array(
        'entries' => $entries,
        'users'   => $users,
        'events'  => $events,
        'statuses'=> $statuses,
        'file'    => $file,
        'matched' => $matched,
        'total'   => $matched,
        'has_more'=> ( $matched > ( $offset + $collected ) ),
    );
}

function wp_audio_reader_get_last_log_entries( $limit = 100, $settings = null ) {
    $result = wp_audio_reader_query_log_entries(
        array(
            'limit' => $limit,
            'order' => 'desc',
        ),
        $settings
    );

    return $result['entries'];
}

function wp_audio_reader_prepare_log_status( $settings = null ) {
    $settings = $settings ? $settings : wp_audio_reader_get_log_settings();
    $file = wp_audio_reader_get_log_file_path( null, $settings );
    $file_exists = file_exists( $file );
    $size = $file_exists ? filesize( $file ) : 0;
    $max_bytes = (float) $settings['max_size_mb'] * MB_IN_BYTES;
    $percent = ( $max_bytes > 0 ) ? min( 100, ( $size / $max_bytes ) * 100 ) : 0;
    $rotation = wp_date( 'Y-m-01', strtotime( '+1 month', current_time( 'timestamp' ) ) );
    $warning_threshold = (float) apply_filters( 'wp_audio_reader_log_warning_threshold', 80 );

    $status = array(
        'file_path'     => $file,
        'file_exists'   => $file_exists,
        'file_size'     => $size,
        'file_size_hr'  => wp_audio_reader_human_size( $size ),
        'max_size'      => $max_bytes,
        'max_size_hr'   => wp_audio_reader_human_size( $max_bytes ),
        'percent'       => $percent,
        'rotation'      => $rotation,
        'directory'     => wp_audio_reader_resolve_log_directory( $settings ),
        'over_limit'    => ( $max_bytes > 0 && $size > $max_bytes ),
        'current_file'  => basename( $file ),
        'warning_threshold' => $warning_threshold,
        'near_limit'    => ( $max_bytes > 0 && $percent >= $warning_threshold ),
    );

    return $status;
}

function wp_audio_reader_get_log_files( $settings = null ) {
    if ( null === $settings ) {
        $settings = wp_audio_reader_get_log_settings();
    }

    $dir = wp_audio_reader_resolve_log_directory( $settings );
    if ( ! is_dir( $dir ) ) {
        return array();
    }

    $pattern = trailingslashit( $dir ) . 'wp-audio-reader-adminlog-*.txt';
    $files   = glob( $pattern );
    if ( empty( $files ) ) {
        return array();
    }

    $list = array();
    foreach ( $files as $path ) {
        $basename = basename( $path );
        $size     = filesize( $path );
        $list[]   = array(
            'path'        => $path,
            'name'        => $basename,
            'size'        => $size,
            'size_hr'     => wp_audio_reader_human_size( $size ),
            'modified'    => filemtime( $path ),
            'url_encoded' => rawurlencode( $basename ),
        );
    }

    usort(
        $list,
        function( $a, $b ) {
            return strcmp( $b['name'], $a['name'] );
        }
    );

    return $list;
}

function wp_audio_reader_resolve_log_file_by_name( $filename, $settings = null ) {
    if ( null === $settings ) {
        $settings = wp_audio_reader_get_log_settings();
    }

    $filename = trim( (string) $filename );
    if ( '' === $filename ) {
        return wp_audio_reader_get_log_file_path( null, $settings );
    }

    $filename = basename( $filename );
    if ( ! preg_match( '/^wp-audio-reader-adminlog-\d{4}-\d{2}\.txt$/', $filename ) ) {
        return '';
    }

    $path = trailingslashit( wp_audio_reader_resolve_log_directory( $settings ) ) . $filename;

    return file_exists( $path ) ? $path : '';
}

function wp_audio_reader_register_log_settings() {
    register_setting(
        'wp_audio_reader_logs_group',
        WP_AUDIO_READER_LOG_SETTINGS_OPTION,
        'wp_audio_reader_sanitize_log_settings'
    );
}

function wp_audio_reader_register_log_admin_actions() {
    add_action( 'admin_post_wp_audio_reader_download_log', 'wp_audio_reader_handle_download_log' );
    add_action( 'admin_post_wp_audio_reader_delete_current_log', 'wp_audio_reader_handle_delete_current_log' );
    add_action( 'admin_post_wp_audio_reader_delete_old_logs', 'wp_audio_reader_handle_delete_old_logs' );
}

function wp_audio_reader_logs_redirect_url() {
    $url = wp_get_referer();
    if ( ! $url || false === strpos( $url, 'wp_audio_reader_logs' ) ) {
        $url = admin_url( 'admin.php?page=wp_audio_reader_logs' );
    }

    return $url;
}

function wp_audio_reader_handle_download_log() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to access this page.', 'wp-audio-reader' ) );
    }

    $log_name = isset( $_GET['log'] ) ? sanitize_text_field( wp_unslash( $_GET['log'] ) ) : '';
    $nonce_action = 'wp_audio_reader_download_log' . ( $log_name ? '_' . $log_name : '' );
    check_admin_referer( $nonce_action );
    $settings = wp_audio_reader_get_log_settings();
    $file = wp_audio_reader_resolve_log_file_by_name( $log_name, $settings );
    if ( '' === $file || ! file_exists( $file ) ) {
        wp_audio_reader_add_log_notice( __( 'Admin log file does not exist yet.', 'wp-audio-reader' ), 'warning' );
        wp_safe_redirect( wp_audio_reader_logs_redirect_url() );
        exit;
    }

    $basename     = basename( $file );
    $log_message  = sprintf( __( 'Admin log downloaded (%s)', 'wp-audio-reader' ), $basename );
    wp_audio_reader_write_admin_log( 'DOWNLOAD', __( 'Admin Logs', 'wp-audio-reader' ), __( 'Download log', 'wp-audio-reader' ), '-', $log_message, 'success', $settings, true );

    nocache_headers();
    header( 'Content-Type: text/plain; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename=' . $basename );
    if ( false !== ( $size = @filesize( $file ) ) ) {
        header( 'Content-Length: ' . $size );
    }
    readfile( $file );
    exit;
}

function wp_audio_reader_handle_delete_current_log() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to access this page.', 'wp-audio-reader' ) );
    }

    $log_name = isset( $_GET['log'] ) ? sanitize_text_field( wp_unslash( $_GET['log'] ) ) : '';
    $nonce_action = 'wp_audio_reader_delete_current_log' . ( $log_name ? '_' . $log_name : '' );
    check_admin_referer( $nonce_action );
    $settings = wp_audio_reader_get_log_settings();
    $file = wp_audio_reader_resolve_log_file_by_name( $log_name, $settings );
    if ( '' === $file || ! file_exists( $file ) ) {
        wp_audio_reader_add_log_notice( __( 'Admin log file does not exist yet.', 'wp-audio-reader' ), 'warning' );
        wp_safe_redirect( wp_audio_reader_logs_redirect_url() );
        exit;
    }

    $basename = basename( $file );
    if ( @unlink( $file ) ) {
        wp_audio_reader_add_log_notice( __( 'Current admin log file deleted.', 'wp-audio-reader' ), 'success' );
        wp_audio_reader_write_admin_log( 'DELETE_LOG', __( 'Admin Logs', 'wp-audio-reader' ), $basename, 'present', 'deleted', 'success', $settings, true );
    } else {
        wp_audio_reader_add_log_notice( __( 'Failed to delete the current admin log file.', 'wp-audio-reader' ) );
        wp_audio_reader_write_admin_log( 'DELETE_LOG', __( 'Admin Logs', 'wp-audio-reader' ), $basename, 'present', 'failed', 'error', $settings, true );
    }

    wp_safe_redirect( wp_audio_reader_logs_redirect_url() );
    exit;
}

function wp_audio_reader_handle_delete_old_logs() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to access this page.', 'wp-audio-reader' ) );
    }

    check_admin_referer( 'wp_audio_reader_delete_old_logs' );
    $settings = wp_audio_reader_get_log_settings();
    $deleted  = wp_audio_reader_cleanup_old_logs( $settings, true );

    if ( ! empty( $deleted ) ) {
        foreach ( $deleted as $file ) {
            wp_audio_reader_write_admin_log( 'DELETE_LOG', __( 'Admin Logs', 'wp-audio-reader' ), $file, 'old', 'deleted', 'success', $settings, true );
        }
    }

    if ( empty( $deleted ) ) {
        wp_audio_reader_add_log_notice( __( 'No log files met the deletion criteria.', 'wp-audio-reader' ), 'warning' );
    }

    wp_safe_redirect( wp_audio_reader_logs_redirect_url() );
    exit;
}

function wp_audio_reader_run_scheduled_log_tasks() {
    if ( ! is_admin() ) {
        return;
    }

    $settings = wp_audio_reader_get_log_settings();
    if ( ! empty( $settings['enabled'] ) ) {
        $dir = wp_audio_reader_resolve_log_directory( $settings );
        wp_audio_reader_ensure_log_directory( $dir, $settings );
    }

    if ( function_exists( 'wp_audio_reader_get_user_log_settings' ) ) {
        $user_settings = wp_audio_reader_get_user_log_settings();
        if ( ! empty( $user_settings['enabled'] ) ) {
            $user_dir = wp_audio_reader_get_user_log_directory( $user_settings );
            wp_audio_reader_ensure_log_directory( $user_dir, $user_settings );
        }
    }
}

function wp_audio_reader_mark_settings_context_logged( $context ) {
    $context = sanitize_key( $context );
    if ( ! isset( $GLOBALS['wp_audio_reader_logged_settings_contexts'] ) || ! is_array( $GLOBALS['wp_audio_reader_logged_settings_contexts'] ) ) {
        $GLOBALS['wp_audio_reader_logged_settings_contexts'] = array();
    }

    $GLOBALS['wp_audio_reader_logged_settings_contexts'][ $context ] = true;
}

function wp_audio_reader_should_skip_settings_context( $context ) {
    $context = sanitize_key( $context );
    return ! empty( $GLOBALS['wp_audio_reader_logged_settings_contexts'][ $context ] );
}

function wp_audio_reader_get_settings_context_label( $context ) {
    $context = sanitize_key( $context );
    $map     = array(
        'general'   => __( 'General Settings', 'wp-audio-reader' ),
        'tts'       => __( 'TTS Settings', 'wp-audio-reader' ),
        'logs'      => __( 'Admin Logs', 'wp-audio-reader' ),
        'user_logs' => __( 'User Log Settings', 'wp-audio-reader' ),
    );

    return $map[ $context ] ?? $context;
}

function wp_audio_reader_log_option_changes( $old_value, $new_value, $context, $settings = null, $force_logging = false, $log_when_unchanged = false ) {
    if ( null === $settings ) {
        $settings = wp_audio_reader_get_log_settings();
    }

    $context_slug    = sanitize_key( $context );
    if ( '' === $context_slug ) {
        $context_slug = $context;
    }
    $force_logging   = $force_logging || ( 'logs' === $context_slug );
    $logging_enabled = ! empty( $settings['enabled'] );
    $can_write       = $logging_enabled || $force_logging;
    $force_flag      = $force_logging && ! $logging_enabled;

    $old_value = is_array( $old_value ) ? $old_value : array();
    $new_value = is_array( $new_value ) ? $new_value : array();
    $keys = array_unique( array_merge( array_keys( $old_value ), array_keys( $new_value ) ) );

    $context_label = wp_audio_reader_get_settings_context_label( $context_slug );

    $changes_logged = false;

    foreach ( $keys as $key ) {
        $old = $old_value[ $key ] ?? null;
        $new = $new_value[ $key ] ?? null;
        if ( wp_audio_reader_log_values_equal( $old, $new ) ) {
            continue;
        }
        $pattern = wp_audio_reader_detect_suspicious_pattern( $new );
        if ( '' !== $pattern ) {
            wp_audio_reader_handle_suspicious_pattern( $context_label, $key, $pattern, $settings );
        }
        if ( $can_write ) {
            wp_audio_reader_write_admin_log( 'SETTINGS_CHANGE', $context_slug, $key, $old, $new, 'success', $settings, $force_flag );
            $changes_logged = true;
        }
    }

    if ( ! $changes_logged && $log_when_unchanged && $can_write ) {
        $no_changes = __( 'no changes', 'wp-audio-reader' );
        wp_audio_reader_write_admin_log( 'SETTINGS_SAVE', $context_slug, __( 'changes', 'wp-audio-reader' ), $no_changes, $no_changes, 'info', $settings, $force_flag );
    }
}

function wp_audio_reader_get_cache_action_labels( $actions ) {
    $map = array(
        'wp_cache_flush'                 => __( 'WordPress Object Cache', 'wp-audio-reader' ),
        'wp_cache_clear_cache'           => __( 'WP Super Cache', 'wp-audio-reader' ),
        'rocket_clean_domain'            => __( 'WP Rocket', 'wp-audio-reader' ),
        'w3tc_flush_all'                 => __( 'W3 Total Cache', 'wp-audio-reader' ),
        'litespeed_cache_purge_all'      => __( 'LiteSpeed Cache', 'wp-audio-reader' ),
        'siteground_optimizer_purge_cache' => __( 'SiteGround Optimizer', 'wp-audio-reader' ),
    );

    $labels = array();
    foreach ( (array) $actions as $action ) {
        $labels[] = $map[ $action ] ?? $action;
    }

    return $labels;
}

function wp_audio_reader_log_cache_flush_result( $result, $settings, $force = false ) {
    if ( ! function_exists( 'wp_audio_reader_write_admin_log' ) ) {
        return;
    }

    $actions = isset( $result['actions'] ) && is_array( $result['actions'] ) ? $result['actions'] : array();
    $labels  = wp_audio_reader_get_cache_action_labels( $actions );
    $summary = $labels ? implode( ', ', $labels ) : __( 'No cache integrations detected', 'wp-audio-reader' );
    $flushed = ! empty( $result['flushed'] );

    wp_audio_reader_write_admin_log(
        'CACHE_FLUSH',
        __( 'Cache Maintenance', 'wp-audio-reader' ),
        __( 'Detected caches', 'wp-audio-reader' ),
        '-',
        $summary,
        $flushed ? 'success' : 'info',
        $settings,
        $force
    );
}

function wp_audio_reader_log_general_update( $old_value, $value, $option ) {
    if ( wp_audio_reader_should_skip_settings_context( 'general' ) ) {
        return;
    }

    $settings = wp_audio_reader_get_log_settings();
    wp_audio_reader_log_option_changes( $old_value, $value, 'general', $settings, true );
    if ( function_exists( 'wp_audio_reader_flush_detected_caches' ) ) {
        $flush = wp_audio_reader_flush_detected_caches();
        wp_audio_reader_log_cache_flush_result( $flush, $settings, true );
    }
}

function wp_audio_reader_log_tts_update( $old_value, $value, $option ) {
    if ( wp_audio_reader_should_skip_settings_context( 'tts' ) ) {
        return;
    }

    $settings = wp_audio_reader_get_log_settings();
    wp_audio_reader_log_option_changes( $old_value, $value, 'tts', $settings, true );
    if ( function_exists( 'wp_audio_reader_flush_detected_caches' ) ) {
        $flush = wp_audio_reader_flush_detected_caches();
        wp_audio_reader_log_cache_flush_result( $flush, $settings, true );
    }
}

function wp_audio_reader_log_logs_update( $old_value, $value, $option ) {
    if ( wp_audio_reader_should_skip_settings_context( 'logs' ) ) {
        return;
    }

    $settings = wp_audio_reader_get_log_settings();
    wp_audio_reader_log_option_changes( $old_value, $value, 'logs', $settings, true );
    if ( function_exists( 'wp_audio_reader_flush_detected_caches' ) ) {
        $flush         = wp_audio_reader_flush_detected_caches();
        wp_audio_reader_log_cache_flush_result( $flush, $settings, true );
    }
}

add_action( 'admin_init', 'wp_audio_reader_register_log_settings' );
add_action( 'admin_init', 'wp_audio_reader_register_log_admin_actions' );
add_action( 'admin_init', 'wp_audio_reader_run_scheduled_log_tasks' );
add_action( 'admin_notices', 'wp_audio_reader_output_log_notices' );
add_action( 'update_option_wp_audio_reader_general', 'wp_audio_reader_log_general_update', 10, 3 );
add_action( 'update_option_wp_audio_reader_tts', 'wp_audio_reader_log_tts_update', 10, 3 );
add_action( 'update_option_' . WP_AUDIO_READER_LOG_SETTINGS_OPTION, 'wp_audio_reader_log_logs_update', 10, 3 );
add_action( 'admin_init', 'wp_audio_reader_capture_admin_settings_save', 1 );

function wp_audio_reader_capture_admin_settings_save() {
    static $processed = false;

    if ( $processed ) {
        return;
    }

    if ( ! is_admin() ) {
        return;
    }

    if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
        return;
    }

    $action = isset( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : '';
    if ( 'update' !== $action ) {
        return;
    }

    $option_page = isset( $_POST['option_page'] ) ? sanitize_key( wp_unslash( $_POST['option_page'] ) ) : '';
    if ( '' === $option_page ) {
        return;
    }

    $map = array(
        'wp_audio_reader_general_group' => array(
            'option'   => 'wp_audio_reader_general',
            'sanitize' => function_exists( 'wp_audio_reader_sanitize_general_options' ) ? 'wp_audio_reader_sanitize_general_options' : null,
            'context'  => 'general',
        ),
        'wp_audio_reader_tts_group' => array(
            'option'   => 'wp_audio_reader_tts',
            'sanitize' => function_exists( 'wp_audio_reader_sanitize_tts_options' ) ? 'wp_audio_reader_sanitize_tts_options' : null,
            'context'  => 'tts',
        ),
        'wp_audio_reader_logs_group' => array(
            'option'   => WP_AUDIO_READER_LOG_SETTINGS_OPTION,
            'sanitize' => 'wp_audio_reader_sanitize_log_settings',
            'context'  => 'logs',
        ),
        'wp_audio_reader_user_logs_group' => array(
            'option'   => WP_AUDIO_READER_USER_LOG_SETTINGS_OPTION,
            'sanitize' => function_exists( 'wp_audio_reader_sanitize_user_log_settings' ) ? 'wp_audio_reader_sanitize_user_log_settings' : null,
            'context'  => 'user_logs',
        ),
    );

    if ( ! isset( $map[ $option_page ] ) ) {
        return;
    }

    $config = $map[ $option_page ];
    $option = $config['option'];
    $raw    = isset( $_POST[ $option ] ) ? wp_unslash( $_POST[ $option ] ) : array();
    if ( ! is_array( $raw ) ) {
        $raw = array();
    }

    $new_value = $raw;
    if ( isset( $config['sanitize'] ) && is_callable( $config['sanitize'] ) ) {
        $new_value = call_user_func( $config['sanitize'], $raw );
    }
    if ( ! is_array( $new_value ) ) {
        $new_value = array();
    }

    $old_value = get_option( $option, array() );
    if ( ! is_array( $old_value ) ) {
        $old_value = array();
    }

    $settings = wp_audio_reader_get_log_settings();

    wp_audio_reader_log_option_changes( $old_value, $new_value, $config['context'], $settings, true, true );
    wp_audio_reader_mark_settings_context_logged( $config['context'] );

    if ( function_exists( 'wp_audio_reader_flush_detected_caches' ) ) {
        $flush = wp_audio_reader_flush_detected_caches();
        wp_audio_reader_log_cache_flush_result( $flush, $settings, true );
    }

    $processed = true;
}

function wp_audio_reader_admin_bar_log_alert( $admin_bar ) {
    if ( ! is_admin_bar_showing() || ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $messages = array();
    $href      = admin_url( 'admin.php?page=wp_audio_reader_logs' );

    $settings = wp_audio_reader_get_log_settings();
    if ( ! empty( $settings['enabled'] ) ) {
        $status = wp_audio_reader_prepare_log_status( $settings );
        if ( ! empty( $status['over_limit'] ) ) {
            $messages[] = sprintf(
                __( 'Admin log %1$s is above the configured limit (%2$s).', 'wp-audio-reader' ),
                $status['current_file'],
                $status['max_size_hr']
            );
        }
    }

    if ( function_exists( 'wp_audio_reader_get_user_log_settings' ) ) {
        $user_settings = wp_audio_reader_get_user_log_settings();
        if ( ! empty( $user_settings['enabled'] ) && function_exists( 'wp_audio_reader_prepare_user_log_status' ) ) {
            $user_status = wp_audio_reader_prepare_user_log_status( $user_settings );
            if ( ! empty( $user_status['over_limit'] ) ) {
                $messages[] = sprintf(
                    __( 'User log %1$s is above the configured limit (%2$s).', 'wp-audio-reader' ),
                    $user_status['current_file'],
                    $user_status['max_size_hr']
                );
            }
        }
    }

    if ( empty( $messages ) ) {
        return;
    }

    $admin_bar->add_node(
        array(
            'id'    => 'wp-audio-reader-log-alert',
            'title' => '⚠ ' . esc_html__( 'Audio Reader logs require attention', 'wp-audio-reader' ),
            'href'  => $href,
            'meta'  => array(
                'title' => implode( ' | ', $messages ),
                'class' => 'wp-audio-reader-log-alert',
            ),
        )
    );

    foreach ( $messages as $index => $message ) {
        $admin_bar->add_node(
            array(
                'id'     => 'wp-audio-reader-log-alert-' . $index,
                'parent' => 'wp-audio-reader-log-alert',
                'title'  => esc_html( $message ),
                'href'   => $href,
            )
        );
    }
}
add_action( 'admin_bar_menu', 'wp_audio_reader_admin_bar_log_alert', 200 );

