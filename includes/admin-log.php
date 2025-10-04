<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once WP_AUDIO_READER_PATH . 'includes/i18n-audit.php';

define( 'WP_AUDIO_READER_LOG_SETTINGS_OPTION', 'wp_audio_reader_log_settings' );
define( 'WP_AUDIO_READER_LOG_STATE_OPTION', 'wp_audio_reader_log_state' );
define( 'WP_AUDIO_READER_LOG_AUDIT_TRANSIENT', 'wp_audio_reader_i18n_audit_results' );
define( 'WP_AUDIO_READER_LOG_HTACCESS_CONTENT', "<Files \"*.txt\">\nRequire all denied\n</Files>\n" );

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
        'retention_months'  => 6,
        'anonymize_ip'      => 0,
        'email_alert'       => 0,
        'audit_enabled'     => 1,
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

    $settings['anonymize_ip']  = ! empty( $settings['anonymize_ip'] ) ? 1 : 0;
    $settings['email_alert']   = ! empty( $settings['email_alert'] ) ? 1 : 0;
    $settings['audit_enabled'] = ! empty( $settings['audit_enabled'] ) ? 1 : 0;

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

    $output['anonymize_ip']  = ! empty( $input['anonymize_ip'] ) ? 1 : 0;
    $output['email_alert']   = ! empty( $input['email_alert'] ) ? 1 : 0;
    $output['audit_enabled'] = ! empty( $input['audit_enabled'] ) ? 1 : 0;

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

    $key   = 'email_' . $topic;
    $now   = time();
    $delay = HOUR_IN_SECONDS;

    if ( isset( $state[ $key ] ) && ( $now - intval( $state[ $key ] ) ) < $delay ) {
        return;
    }

    $sent = wp_mail( get_option( 'admin_email' ), $subject, $message );
    if ( $sent ) {
        $state[ $key ] = $now;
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
    $expected = WP_AUDIO_READER_LOG_HTACCESS_CONTENT;

    if ( file_exists( $htaccess ) ) {
        $current = file_get_contents( $htaccess );
        if ( false !== $current && trim( $current ) !== trim( $expected ) ) {
            $warning = __( 'Admin log protection file was modified and has been restored.', 'wp-audio-reader' );
            wp_audio_reader_add_log_notice( $warning, 'warning' );
            wp_audio_reader_maybe_send_log_email( 'suspicious', __( 'WP Audio Reader admin log warning', 'wp-audio-reader' ), $warning, $settings );
        }
    }

    if ( false === file_put_contents( $htaccess, $expected ) ) {
        $message = __( 'WP Audio Reader could not write the .htaccess protection for admin logs.', 'wp-audio-reader' );
        wp_audio_reader_add_log_notice( $message );
        wp_audio_reader_maybe_send_log_email( 'directory', __( 'WP Audio Reader admin log error', 'wp-audio-reader' ), $message, $settings );
        return false;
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

function wp_audio_reader_write_admin_log( $action, $context, $field, $old, $new, $result = 'success', $settings = null ) {
    $settings = $settings ? $settings : wp_audio_reader_get_log_settings();
    if ( empty( $settings['enabled'] ) ) {
        return false;
    }

    $dir = wp_audio_reader_resolve_log_directory( $settings );
    if ( ! wp_audio_reader_ensure_log_directory( $dir, $settings ) ) {
        return false;
    }

    $file = wp_audio_reader_get_log_file_path( null, $settings );
    $max_bytes = (float) $settings['max_size_mb'] * MB_IN_BYTES;
    if ( $max_bytes > 0 && file_exists( $file ) && filesize( $file ) >= $max_bytes ) {
        $message = sprintf( __( 'Admin log file reached the configured size limit (%s).', 'wp-audio-reader' ), wp_audio_reader_human_size( $max_bytes ) );
        wp_audio_reader_add_log_notice( $message, 'warning' );
        wp_audio_reader_maybe_send_log_email( 'size', __( 'WP Audio Reader admin log limit reached', 'wp-audio-reader' ), $message, $settings );
        return false;
    }

    $user = wp_get_current_user();
    $user_id = $user ? intval( $user->ID ) : 0;
    $user_name = $user && $user->exists() ? $user->display_name : 'system';
    if ( '' === trim( $user_name ) ) {
        $user_name = $user && ! empty( $user->user_login ) ? $user->user_login : 'system';
    }

    $ip = wp_audio_reader_maybe_anonymize_ip( wp_audio_reader_get_ip_address(), $settings );
    $timestamp = wp_date( 'Y-m-d H:i:s', current_time( 'timestamp' ) );
    $change = wp_audio_reader_format_log_value( $old ) . '→' . wp_audio_reader_format_log_value( $new );
    $parts = array(
        '[' . $timestamp . ']',
        sprintf( '%s(ID:%d)', $user_name, $user_id ),
        strtoupper( $action ),
        $context,
        $field,
        $change,
        strtolower( $result ),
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

function wp_audio_reader_get_last_log_entries( $limit = 100, $settings = null ) {
    $settings = $settings ? $settings : wp_audio_reader_get_log_settings();
    $file = wp_audio_reader_get_log_file_path( null, $settings );
    if ( ! file_exists( $file ) ) {
        return array();
    }

    $limit = max( 1, intval( $limit ) );
    $entries = array();

    try {
        $spl = new SplFileObject( $file, 'r' );
        $spl->seek( PHP_INT_MAX );
        $last_line = $spl->key();
        $start = max( 0, $last_line - $limit + 1 );

        for ( $line = $start; $line <= $last_line; $line++ ) {
            $spl->seek( $line );
            $raw = trim( (string) $spl->current() );
            if ( '' === $raw ) {
                continue;
            }

            $parts = explode( '|', $raw );
            $entries[] = array(
                'timestamp' => isset( $parts[0] ) ? trim( $parts[0], '[]' ) : '',
                'user'      => $parts[1] ?? '',
                'action'    => $parts[2] ?? '',
                'context'   => $parts[3] ?? '',
                'field'     => $parts[4] ?? '',
                'change'    => $parts[5] ?? '',
                'result'    => $parts[6] ?? '',
                'ip'        => $parts[7] ?? '',
                'raw'       => $raw,
            );
        }

    } catch ( Exception $e ) {
        return array();
    }

    return $entries;
}

function wp_audio_reader_prepare_log_status( $settings = null ) {
    $settings = $settings ? $settings : wp_audio_reader_get_log_settings();
    $file = wp_audio_reader_get_log_file_path( null, $settings );
    $file_exists = file_exists( $file );
    $size = $file_exists ? filesize( $file ) : 0;
    $max_bytes = (float) $settings['max_size_mb'] * MB_IN_BYTES;
    $percent = ( $max_bytes > 0 ) ? min( 100, ( $size / $max_bytes ) * 100 ) : 0;
    $rotation = wp_date( 'Y-m-01', strtotime( '+1 month', current_time( 'timestamp' ) ) );

    $status = array(
        'file_path'    => $file,
        'file_exists'  => $file_exists,
        'file_size'    => $size,
        'file_size_hr' => wp_audio_reader_human_size( $size ),
        'max_size'     => $max_bytes,
        'max_size_hr'  => wp_audio_reader_human_size( $max_bytes ),
        'percent'      => $percent,
        'rotation'     => $rotation,
        'directory'    => wp_audio_reader_resolve_log_directory( $settings ),
    );

    return $status;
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

    check_admin_referer( 'wp_audio_reader_download_log' );
    $settings = wp_audio_reader_get_log_settings();
    $file = wp_audio_reader_get_log_file_path( null, $settings );
    if ( ! file_exists( $file ) ) {
        wp_audio_reader_add_log_notice( __( 'Admin log file does not exist yet.', 'wp-audio-reader' ), 'warning' );
        wp_safe_redirect( wp_audio_reader_logs_redirect_url() );
        exit;
    }

    wp_audio_reader_write_admin_log( 'DOWNLOAD', __( 'Admin Logs', 'wp-audio-reader' ), basename( $file ), '', basename( $file ), 'success', $settings );

    nocache_headers();
    header( 'Content-Type: text/plain; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename=' . basename( $file ) );
    header( 'Content-Length: ' . filesize( $file ) );
    readfile( $file );
    exit;
}

function wp_audio_reader_handle_delete_current_log() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to access this page.', 'wp-audio-reader' ) );
    }

    check_admin_referer( 'wp_audio_reader_delete_current_log' );
    $settings = wp_audio_reader_get_log_settings();
    $file = wp_audio_reader_get_log_file_path( null, $settings );
    if ( file_exists( $file ) ) {
        if ( @unlink( $file ) ) {
            wp_audio_reader_add_log_notice( __( 'Current admin log file deleted.', 'wp-audio-reader' ), 'success' );
            wp_audio_reader_write_admin_log( 'DELETE_LOG', __( 'Admin Logs', 'wp-audio-reader' ), basename( $file ), 'present', 'deleted', 'success', $settings );
        } else {
            wp_audio_reader_add_log_notice( __( 'Failed to delete the current admin log file.', 'wp-audio-reader' ) );
        }
    } else {
        wp_audio_reader_add_log_notice( __( 'Admin log file does not exist yet.', 'wp-audio-reader' ), 'warning' );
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
    $deleted = wp_audio_reader_cleanup_old_logs( $settings, true );
    if ( ! empty( $deleted ) ) {
        wp_audio_reader_write_admin_log( 'DELETE_LOG', __( 'Admin Logs', 'wp-audio-reader' ), __( 'Retention cleanup', 'wp-audio-reader' ), count( $deleted ), 0, 'success', $settings );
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
}

function wp_audio_reader_maybe_run_i18n_audit() {
    if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $settings = wp_audio_reader_get_log_settings();
    if ( empty( $settings['audit_enabled'] ) ) {
        delete_transient( WP_AUDIO_READER_LOG_AUDIT_TRANSIENT );
        return;
    }

    $results = get_transient( WP_AUDIO_READER_LOG_AUDIT_TRANSIENT );
    if ( false === $results ) {
        $results = wp_audio_reader_run_i18n_audit( WP_AUDIO_READER_PATH );
        set_transient( WP_AUDIO_READER_LOG_AUDIT_TRANSIENT, $results, 12 * HOUR_IN_SECONDS );
    }

    if ( empty( $results ) || ! is_array( $results ) ) {
        return;
    }

    $state = get_option( WP_AUDIO_READER_LOG_STATE_OPTION, array() );
    if ( ! is_array( $state ) ) {
        $state = array();
    }

    $hash_source = array();
    $warnings = array();

    foreach ( array( 'en_US', 'hu_HU' ) as $locale ) {
        if ( empty( $results[ $locale ]['missing'] ) ) {
            continue;
        }
        $hash_source[ $locale ] = $results[ $locale ]['missing'];
        $missing = $results[ $locale ]['missing'];
        $preview = array_slice( $missing, 0, 3 );
        $warnings[] = sprintf( __( '⚠ WP Audio Reader: Missing %1$d translation(s) for %2$s. Example: %3$s', 'wp-audio-reader' ), count( $missing ), $locale, implode( ', ', $preview ) );
    }

    if ( empty( $warnings ) ) {
        $state['audit_hash'] = md5( 'ok' );
        update_option( WP_AUDIO_READER_LOG_STATE_OPTION, $state );
        return;
    }

    $hash = md5( wp_json_encode( $hash_source ) );
    if ( isset( $state['audit_hash'] ) && $state['audit_hash'] === $hash ) {
        return;
    }

    foreach ( $warnings as $warning ) {
        wp_audio_reader_add_log_notice( $warning, 'warning' );
    }

    $state['audit_hash'] = $hash;
    update_option( WP_AUDIO_READER_LOG_STATE_OPTION, $state );
}

function wp_audio_reader_log_option_changes( $old_value, $new_value, $context, $settings = null ) {
    if ( null === $settings ) {
        $settings = wp_audio_reader_get_log_settings();
    }

    if ( empty( $settings['enabled'] ) ) {
        return;
    }

    $old_value = is_array( $old_value ) ? $old_value : array();
    $new_value = is_array( $new_value ) ? $new_value : array();
    $keys = array_unique( array_merge( array_keys( $old_value ), array_keys( $new_value ) ) );

    foreach ( $keys as $key ) {
        $old = $old_value[ $key ] ?? null;
        $new = $new_value[ $key ] ?? null;
        if ( wp_audio_reader_log_values_equal( $old, $new ) ) {
            continue;
        }
        wp_audio_reader_write_admin_log( 'SETTINGS_CHANGE', $context, $key, $old, $new, 'success', $settings );
    }
}

function wp_audio_reader_log_general_update( $old_value, $value, $option ) {
    wp_audio_reader_log_option_changes( $old_value, $value, __( 'General Settings', 'wp-audio-reader' ) );
}

function wp_audio_reader_log_tts_update( $old_value, $value, $option ) {
    wp_audio_reader_log_option_changes( $old_value, $value, __( 'TTS Settings', 'wp-audio-reader' ) );
}

function wp_audio_reader_log_logs_update( $old_value, $value, $option ) {
    wp_audio_reader_log_option_changes( $old_value, $value, __( 'Admin Logs', 'wp-audio-reader' ) );
    delete_transient( WP_AUDIO_READER_LOG_AUDIT_TRANSIENT );
}

add_action( 'admin_init', 'wp_audio_reader_register_log_settings' );
add_action( 'admin_init', 'wp_audio_reader_register_log_admin_actions' );
add_action( 'admin_init', 'wp_audio_reader_run_scheduled_log_tasks' );
add_action( 'admin_init', 'wp_audio_reader_maybe_run_i18n_audit' );
add_action( 'admin_notices', 'wp_audio_reader_output_log_notices' );
add_action( 'update_option_wp_audio_reader_general', 'wp_audio_reader_log_general_update', 10, 3 );
add_action( 'update_option_wp_audio_reader_tts', 'wp_audio_reader_log_tts_update', 10, 3 );
add_action( 'update_option_' . WP_AUDIO_READER_LOG_SETTINGS_OPTION, 'wp_audio_reader_log_logs_update', 10, 3 );

