<?php
/**
 * WP Audio Reader - Admin Log
 *
 * Version: 4.2
 * Source: https://www.tavir.hu/wp-audio-reader
 * Author: TavIR (Robert Cseh)
 * Date: 2026-07-03
 */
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
        $base = untrailingslashit( wp_normalize_path( $base ) );
        if ( $path === $base || 0 === strpos( $path, trailingslashit( $base ) ) ) {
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
    $value = str_replace( array( '\r', '\n', '|' ), array( ' ', ' ', 'Ă‚Â¦' ), $value );

    return trim( $value );
}

function wp_audio_reader_is_valid_admin_log_line( $raw ) {
    $raw = (string) $raw;

    if ( '' === trim( $raw ) ) {
        return true;
    }

    $raw = preg_replace( '/^\xEF\xBB\xBF/u', '', $raw );
    $normalized = str_replace( array( "\r\n", "\r" ), "\n", $raw );
    $normalized = trim( $normalized, "\n" );

    if ( preg_match( '/<script|<\/script|\bjavascript:/i', $normalized ) ) {
        return false;
    }

    $parts = explode( '|', $normalized );
    if ( count( $parts ) < 7 ) {
        return false;
    }

    $timestamp_segment = trim( $parts[0] );
    $timestamp_segment = trim( $timestamp_segment, " \t\n\r\0\x0B[]" );
    if ( '' === $timestamp_segment || false === strtotime( $timestamp_segment ) ) {
        return false;
    }

    return true;
}

function wp_audio_reader_quarantine_log_file( $file, $reason, $settings = null ) {
    if ( '' === $file || ! file_exists( $file ) ) {
        return false;
    }

    if ( ! is_scalar( $reason ) ) {
        $reason = wp_json_encode( $reason );
    }

    $reason = preg_replace( '/[\r\n]+/', ' ', wp_strip_all_tags( (string) $reason ) );
    $reason = trim( (string) $reason );
    if ( '' === $reason ) {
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

    return $quarantined;
}

function wp_audio_reader_format_log_value( $value ) {
    if ( is_array( $value ) || is_object( $value ) ) {
        $formatted = wp_json_encode( $value );
    } elseif ( is_bool( $value ) ) {
        $formatted = $value ? '1' : '0';
    } elseif ( null === $value ) {
        $formatted = 'Ă˘Ââ€¦';
    } else {
        $formatted = (string) $value;
    }

    if ( '' === trim( $formatted ) ) {
        $formatted = 'Ă˘Ââ€¦';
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
        __( 'Suspicious input detected for %1$s -> %2$s (pattern: %3$s).', 'wp-audio-reader' ),
        $context,
        $field,
        $pattern
    );

    wp_audio_reader_add_log_notice( $message, 'warning' );
    wp_audio_reader_maybe_send_log_email( 'security', __( 'WP Audio Reader security alert', 'wp-audio-reader' ), $message, $settings );
    wp_audio_reader_write_admin_log( 'SECURITY_ALERT', $context, $field, $pattern, $pattern, 'warning', $settings, true );
}

function wp_audio_reader_get_log_state() {
    $state = get_option( WP_AUDIO_READER_LOG_STATE_OPTION, array() );
    if ( ! is_array( $state ) ) {
        $state = array();
    }

    return $state;
}

function wp_audio_reader_update_log_state( $updates, $merge = true ) {
    $state = wp_audio_reader_get_log_state();

    if ( $merge ) {
        $state = array_merge( $state, $updates );
    } else {
        $state = $updates;
    }

    update_option( WP_AUDIO_READER_LOG_STATE_OPTION, $state );

    return $state;
}

function wp_audio_reader_add_log_notice( $message, $type = 'error' ) {
    $state = wp_audio_reader_get_log_state();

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

    $state = wp_audio_reader_get_log_state();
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

function wp_audio_reader_get_log_limit_keys( $type ) {
    $type = ( 'user' === $type ) ? 'user' : 'admin';
    $prefix = ( 'admin' === $type ) ? 'admin_log' : 'user_log';

    return array(
        'email'     => $prefix . '_email_sent',
        'suspended' => $prefix . '_suspended',
    );
}

function wp_audio_reader_reset_log_limit_state( $type ) {
    $keys = wp_audio_reader_get_log_limit_keys( $type );

    wp_audio_reader_update_log_state(
        array(
            $keys['email']     => false,
            $keys['suspended'] => false,
        )
    );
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

function wp_audio_reader_write_log_protection_file( $path, $contents ) {
    if ( file_exists( $path ) ) {
        $existing = file_get_contents( $path );
        if ( $existing === $contents ) {
            return true;
        }
    }

    return false !== file_put_contents( $path, $contents, LOCK_EX );
}

function wp_audio_reader_protect_log_directory( $dir ) {
    $dir = untrailingslashit( $dir );

    $htaccess = "# WP Audio Reader log protection\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n";
    $web_config = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration>\n  <system.webServer>\n    <security>\n      <authorization>\n        <remove users=\"*\" roles=\"\" verbs=\"\" />\n        <add accessType=\"Deny\" users=\"*\" />\n      </authorization>\n    </security>\n  </system.webServer>\n</configuration>\n";
    $index = "<!doctype html>\n<html><head><meta charset=\"utf-8\"><title>Forbidden</title></head><body>Forbidden</body></html>\n";

    $ok = wp_audio_reader_write_log_protection_file( trailingslashit( $dir ) . '.htaccess', $htaccess );
    $ok = wp_audio_reader_write_log_protection_file( trailingslashit( $dir ) . 'web.config', $web_config ) && $ok;
    $ok = wp_audio_reader_write_log_protection_file( trailingslashit( $dir ) . 'index.html', $index ) && $ok;

    return $ok;
}

function wp_audio_reader_ensure_log_directory( $dir, $settings = null ) {
    if ( ! wp_mkdir_p( $dir ) ) {
        $message = __( 'WP Audio Reader could not create the admin log directory.', 'wp-audio-reader' );
        wp_audio_reader_add_log_notice( $message );
        wp_audio_reader_maybe_send_log_email( 'directory', __( 'WP Audio Reader admin log error', 'wp-audio-reader' ), $message, $settings );
        return false;
    }

    if ( ! wp_audio_reader_protect_log_directory( $dir ) ) {
        $message = __( 'WP Audio Reader could not write log directory protection files.', 'wp-audio-reader' );
        wp_audio_reader_add_log_notice( $message, 'warning' );
        wp_audio_reader_maybe_send_log_email( 'directory_protection', __( 'WP Audio Reader log protection warning', 'wp-audio-reader' ), $message, $settings );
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

    $result = strtolower( (string) $result );
    if ( '' === $result ) {
        $result = 'success';
    }

    if ( ! $force && ! in_array( $result, array( 'error', 'warning' ), true ) ) {
        if ( wp_audio_reader_log_values_equal( $old, $new ) ) {
            return false;
        }

        $formatted_old = wp_audio_reader_format_log_value( $old );
        $formatted_new = wp_audio_reader_format_log_value( $new );
        if ( $formatted_old === $formatted_new ) {
            return false;
        }
    }

    $dir = wp_audio_reader_resolve_log_directory( $settings );
    if ( ! wp_audio_reader_ensure_log_directory( $dir, $settings ) ) {
        return false;
    }

    $file        = wp_audio_reader_get_log_file_path( null, $settings );
    $file_exists = file_exists( $file );
    $max_bytes   = (float) $settings['max_size_mb'] * MB_IN_BYTES;
    $state       = wp_audio_reader_get_log_state();
    $keys        = wp_audio_reader_get_log_limit_keys( 'admin' );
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
        $message = sprintf( __( 'Admin log file reached the configured size limit (%s).', 'wp-audio-reader' ), wp_audio_reader_human_size( $max_bytes ) );
        if ( ! $email_sent ) {
            wp_audio_reader_add_log_notice( $message, 'warning' );
            wp_audio_reader_maybe_send_log_email( 'size', __( 'WP Audio Reader admin log limit reached', 'wp-audio-reader' ), $message, $settings );
            wp_audio_reader_update_log_state( array( $keys['email'] => true ) );
            $email_sent = true;
        }

        if ( $size >= ( 2 * $max_bytes ) ) {
            if ( ! $suspended ) {
                $timestamp       = wp_date( 'Y-m-d H:i:s', current_time( 'timestamp' ) );
                $suspension_note = '[SYSTEM] Log suspended due to file size >2x limit.';
                $parts           = array(
                    '[' . $timestamp . ']',
                    'system(ID:0)',
                    'SYSTEM',
                    'LOG',
                    'SUSPEND',
                    $suspension_note,
                    'notice',
                    'ROLE:system',
                    'IP:-',
                );
                $system_line = implode( '|', array_map( 'wp_audio_reader_escape_log_segment', $parts ) ) . "\n";
                $system_written = file_put_contents( $file, $system_line, FILE_APPEND | LOCK_EX );
                if ( false === $system_written ) {
                    $error_message = __( 'Failed to append suspension notice to the WP Audio Reader admin log.', 'wp-audio-reader' );
                    wp_audio_reader_add_log_notice( $error_message );
                    wp_audio_reader_maybe_send_log_email( 'write', __( 'WP Audio Reader admin log error', 'wp-audio-reader' ), $error_message, $settings );
                }
            }

            wp_audio_reader_update_log_state( array( $keys['suspended'] => true ) );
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
    $formatted_old = isset( $formatted_old ) ? $formatted_old : wp_audio_reader_format_log_value( $old );
    $formatted_new = isset( $formatted_new ) ? $formatted_new : wp_audio_reader_format_log_value( $new );
    $change        = $formatted_old . '->' . $formatted_new;
    $parts = array(
        '[' . $timestamp . ']',
        sprintf( '%s(ID:%d)', $user_name, $user_id ),
        strtoupper( $action ),
        $context,
        $field,
        $change,
        $result,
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
        if ( '' === $change && ( false !== strpos( $segment, '->' ) || false !== strpos( $segment, '->' ) ) ) {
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

    if ( false === strpos( $change, '->' ) && false !== strpos( $change, '->' ) ) {
        $change = str_replace( '->', '->', $change );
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
    $start_filter  = $args['start_date'] ? strtotime( $args['start_date'] . ' 00:00:00' ) : null;
    $end_filter    = $args['end_date'] ? strtotime( $args['end_date'] . ' 23:59:59' ) : null;

    $entries      = array();
    $users        = array();
    $events       = array();
    $matched      = 0;
    $collected    = 0;

    foreach ( $lines as $raw ) {
        if ( ! wp_audio_reader_is_valid_admin_log_line( $raw ) ) {
            $reason      = __( 'corrupted entry detected', 'wp-audio-reader' );
            $quarantined = wp_audio_reader_quarantine_log_file( $file, $reason, $settings );
            if ( $quarantined ) {
                $reason_note = preg_replace( '/[\r\n]+/', ' ', wp_strip_all_tags( (string) $reason ) );
                $reason_note = trim( (string) $reason_note );
                $new_value   = basename( $quarantined );
                if ( '' !== $reason_note ) {
                    $new_value .= ' reason=' . $reason_note;
                }
                wp_audio_reader_write_admin_log( 'QUARANTINE', __( 'Admin Logs', 'wp-audio-reader' ), basename( $file ), 'active', $new_value, 'warning', $settings, true );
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

        if ( $user_filter && false === stripos( $entry['user'], $user_filter ) ) {
            continue;
        }

        if ( $event_filter && strtoupper( $entry['action'] ) !== $event_filter ) {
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

    return array(
        'entries' => $entries,
        'users'   => array_values( $users ),
        'events'  => array_values( $events ),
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
        wp_audio_reader_reset_log_limit_state( 'admin' );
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

function wp_audio_reader_log_option_changes( $old_value, $new_value, $context, $settings = null, $force_logging = false ) {
    if ( null === $settings ) {
        $settings = wp_audio_reader_get_log_settings();
    }

    $force_logging   = $force_logging || ( __( 'Admin Logs', 'wp-audio-reader' ) === $context );
    $logging_enabled = ! empty( $settings['enabled'] );
    $can_write       = $logging_enabled || $force_logging;
    $force_flag      = $force_logging && ! $logging_enabled;

    $old_value = is_array( $old_value ) ? $old_value : array();
    $new_value = is_array( $new_value ) ? $new_value : array();
    $keys = array_unique( array_merge( array_keys( $old_value ), array_keys( $new_value ) ) );

    foreach ( $keys as $key ) {
        $old = $old_value[ $key ] ?? null;
        $new = $new_value[ $key ] ?? null;
        if ( wp_audio_reader_log_values_equal( $old, $new ) ) {
            continue;
        }
        $pattern = wp_audio_reader_detect_suspicious_pattern( $new );
        if ( '' !== $pattern ) {
            wp_audio_reader_handle_suspicious_pattern( $context, $key, $pattern, $settings );
        }
        if ( $can_write ) {
            wp_audio_reader_write_admin_log( 'SETTINGS_CHANGE', $context, $key, $old, $new, 'success', $settings, $force_flag );
        }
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
    $settings = wp_audio_reader_get_log_settings();
    wp_audio_reader_log_option_changes( $old_value, $value, __( 'General Settings', 'wp-audio-reader' ), $settings, true );
    if ( function_exists( 'wp_audio_reader_flush_detected_caches' ) ) {
        $flush = wp_audio_reader_flush_detected_caches();
        wp_audio_reader_log_cache_flush_result( $flush, $settings, true );
    }
}

function wp_audio_reader_log_tts_update( $old_value, $value, $option ) {
    $settings = wp_audio_reader_get_log_settings();
    wp_audio_reader_log_option_changes( $old_value, $value, __( 'TTS Settings', 'wp-audio-reader' ), $settings, true );
    if ( function_exists( 'wp_audio_reader_flush_detected_caches' ) ) {
        $flush = wp_audio_reader_flush_detected_caches();
        wp_audio_reader_log_cache_flush_result( $flush, $settings, true );
    }
}

function wp_audio_reader_log_logs_update( $old_value, $value, $option ) {
    $settings = wp_audio_reader_get_log_settings();
    wp_audio_reader_log_option_changes( $old_value, $value, __( 'Admin Logs', 'wp-audio-reader' ), $settings, true );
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
            'title' => 'Warning: ' . esc_html__( 'Audio Reader logs require attention', 'wp-audio-reader' ),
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










