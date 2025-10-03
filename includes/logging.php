<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Retrieve logging settings with defaults applied.
 *
 * @return array
 */
function wp_audio_reader_get_logging_settings() {
    $defaults = array(
        'path'                 => '',
        'retention_months'     => 2,
        'max_file_size'        => 5242880,
        'anonymize_ips'        => false,
        'size_alert_email'     => false,
        'debug_level'          => 'INFO',
        'strip_sensitive_keys' => array(),
        'alert_emails'         => array(),
        'alert_rate_limit'     => 3,
    );

    $settings = get_option( 'wp_audio_reader_logs', array() );
    if ( is_array( $settings ) ) {
        $settings = wp_parse_args( $settings, $defaults );
    } else {
        $settings = $defaults;
    }

    if ( ! is_array( $settings['strip_sensitive_keys'] ) ) {
        $settings['strip_sensitive_keys'] = array();
    }

    if ( ! is_array( $settings['alert_emails'] ) ) {
        $settings['alert_emails'] = array();
    }

    $settings['debug_level']          = strtoupper( (string) $settings['debug_level'] );
    $settings['alert_rate_limit']     = max( 0, absint( $settings['alert_rate_limit'] ) );
    $settings['size_alert_email']     = ! empty( $settings['size_alert_email'] );
    $settings['alert_emails']         = array_values(
        array_filter(
            array_map( 'sanitize_email', (array) $settings['alert_emails'] )
        )
    );
    $settings['strip_sensitive_keys'] = array_values(
        array_filter(
            array_map( 'sanitize_key', (array) $settings['strip_sensitive_keys'] )
        )
    );

    return $settings;
}

/**
 * Manage the security scanner state.
 *
 * @param bool|null $new_state Optional new state.
 *
 * @return bool Current state.
 */
function wp_audio_reader_security_scanner( $new_state = null ) {
    static $enabled = true;

    if ( null !== $new_state ) {
        $enabled = (bool) $new_state;
    }

    return $enabled;
}

/**
 * Default log directory path.
 *
 * @return string
 */
function wp_audio_reader_get_default_logs_dir() {
    $uploads = wp_get_upload_dir();

    return trailingslashit( wp_normalize_path( $uploads['basedir'] ) ) . 'wp-audio-reader/logs/';
}

function wp_audio_reader_restore_logs_path_default( $settings ) {
    static $restored = false;

    if ( $restored ) {
        return;
    }

    if ( ! is_array( $settings ) ) {
        $settings = array();
    }

    $settings['path'] = wp_audio_reader_get_default_logs_dir();
    $restored         = true;

    update_option( 'wp_audio_reader_logs', $settings );
}

/**
 * Notify administrators about a suspicious logs path attempt.
 *
 * @param string $path Raw path provided.
 */
function wp_audio_reader_notify_suspicious_logs_path( $path ) {
    $cache_key = 'wp_audio_reader_suspicious_path_' . md5( strtolower( $path ) );

    if ( get_transient( $cache_key ) ) {
        return;
    }

    set_transient( $cache_key, 1, HOUR_IN_SECONDS );

    war_log_admin(
        'WARN',
        __( 'Suspicious logs directory path rejected.', 'wp-audio-reader' ),
        array(
            'path'   => $path,
            'source' => 'logs_path_validation',
        )
    );

    $admin_email = get_option( 'admin_email' );
    if ( $admin_email ) {
        $subject = sprintf(
            /* translators: %s: site name */
            __( '[WP Audio Reader] Suspicious logs path on %s', 'wp-audio-reader' ),
            wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES )
        );

        $message_lines = array(
            sprintf( __( 'A suspicious logs directory path was blocked on %s.', 'wp-audio-reader' ), home_url() ),
            sprintf( __( 'Rejected path: %s', 'wp-audio-reader' ), $path ),
        );

        wp_mail( $admin_email, $subject, implode( "\n", $message_lines ) );
    }
}

/**
 * Validate a custom logs directory path.
 *
 * @param string $path Raw path provided by the user.
 *
 * @return string|false Sanitized path or false when invalid.
 */
function wp_audio_reader_validate_logs_path( $path ) {
    if ( empty( $path ) || ! is_string( $path ) ) {
        return false;
    }

    $path      = wp_normalize_path( $path );
    $real_path = untrailingslashit( $path );

    if ( false !== strpos( $real_path, '..' ) || false !== strpos( $real_path, '://' ) ) {
        wp_audio_reader_notify_suspicious_logs_path( $real_path );
        return false;
    }

    if ( ! path_is_absolute( $real_path ) ) {
        return false;
    }

    $uploads_dir = wp_audio_reader_get_default_logs_dir();
    $uploads_dir = trailingslashit( untrailingslashit( $uploads_dir ) );

    if ( 0 === strpos( $real_path, $uploads_dir ) ) {
        return trailingslashit( $real_path );
    }

    if ( ! is_dir( $real_path ) && ! wp_mkdir_p( $real_path ) ) {
        return false;
    }

    if ( ! wp_is_writable( $real_path ) ) {
        return false;
    }

    return trailingslashit( $real_path );
}

/**
 * Determine the active logs directory.
 *
 * @return array { path: string, fallback: bool, error: string|null }
 */
function wp_audio_reader_get_logs_dir( $force_refresh = false ) {
    static $cache = null;

    if ( $force_refresh ) {
        $cache = null;
    }

    if ( null !== $cache ) {
        return $cache;
    }

    $settings = wp_audio_reader_get_logging_settings();
    $path     = ''; // sanitized path
    $error    = null;
    $fallback = false;

    if ( ! empty( $settings['path'] ) ) {
        $validated = wp_audio_reader_validate_logs_path( $settings['path'] );
        if ( false !== $validated ) {
            $path = $validated;
        } else {
            $fallback = true;
            $error    = __( 'The configured logs directory is invalid or not writable. Falling back to default uploads directory.', 'wp-audio-reader' );
            wp_audio_reader_restore_logs_path_default( $settings );
        }
    }

    if ( '' === $path ) {
        $path     = wp_audio_reader_get_default_logs_dir();
        $fallback = $fallback || ! empty( $settings['path'] );
    }

    if ( $fallback && $error ) {
        set_transient( 'wp_audio_reader_logs_path_error', $error, 5 * MINUTE_IN_SECONDS );
    }

    $result = array(
        'path'     => $path,
        'fallback' => $fallback,
        'error'    => $error,
    );

    $cache = $result;

    return $result;
}

/**
 * Reset the cached logs directory info.
 */
function wp_audio_reader_reset_logs_dir_cache() {
    wp_audio_reader_get_logs_dir( true );
}

add_action( 'update_option_wp_audio_reader_logs', 'wp_audio_reader_reset_logs_dir_cache', 10, 0 );
add_action( 'add_option_wp_audio_reader_logs', 'wp_audio_reader_reset_logs_dir_cache', 10, 0 );

/**
 * Ensure that the logs directory exists and contains security files.
 *
 * @return bool
 */
function wp_audio_reader_ensure_logs_directory() {
    $info = wp_audio_reader_get_logs_dir();
    $dir  = $info['path'];

    if ( empty( $dir ) ) {
        return false;
    }

    if ( ! wp_mkdir_p( $dir ) ) {
        return false;
    }

    if ( ! wp_is_writable( $dir ) ) {
        return false;
    }

    $wp_filesystem = wp_audio_reader_get_filesystem();

    if ( ! $wp_filesystem ) {
        return false;
    }

    $htaccess_path = trailingslashit( $dir ) . '.htaccess';
    $index_path    = trailingslashit( $dir ) . 'index.php';

    if ( ! $wp_filesystem->exists( $htaccess_path ) ) {
        $wp_filesystem->put_contents(
            $htaccess_path,
            "Deny from all\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n",
            FS_CHMOD_FILE
        );
    }

    if ( ! $wp_filesystem->exists( $index_path ) ) {
        $wp_filesystem->put_contents(
            $index_path,
            "<?php\nhttp_response_code( 403 );\nexit;\n",
            FS_CHMOD_FILE
        );
    }

    return true;
}

/**
 * Build the absolute path for a log file.
 *
 * @param string      $stream Log stream (admin|user).
 * @param string      $month  Year-month identifier (YYYY-MM).
 * @param string|null $suffix Optional numeric suffix.
 *
 * @return string
 */
function wp_audio_reader_get_log_file_path( $stream, $month, $suffix = null ) {
    $info = wp_audio_reader_get_logs_dir();
    $dir  = trailingslashit( $info['path'] );

    $normalized_suffix = '';
    if ( null !== $suffix && '' !== $suffix ) {
        $normalized_suffix = '-' . ltrim( (string) $suffix, '-' );
    }

    $filename = sprintf( '%s-%s%s.log', $stream, $month, $normalized_suffix );

    return $dir . $filename;
}

/**
 * Retrieve all log files for a given stream and month.
 *
 * @param string $stream Log stream.
 * @param string $month  Year-month identifier.
 *
 * @return array
 */
function wp_audio_reader_get_log_variants( $stream, $month ) {
    $info = wp_audio_reader_get_logs_dir();
    $dir  = trailingslashit( $info['path'] );

    if ( empty( $dir ) || ! is_dir( $dir ) ) {
        return array();
    }

    $pattern = $dir . sprintf( '%s-%s*.log', $stream, $month );
    $files   = glob( $pattern );

    if ( empty( $files ) ) {
        return array();
    }

    natsort( $files );

    return array_values( $files );
}

/**
 * Determine the next rotation suffix for a log file.
 *
 * @param string $stream Log stream.
 * @param string $month  Year-month identifier.
 *
 * @return string
 */
function wp_audio_reader_get_next_log_suffix( $stream, $month ) {
    $files = wp_audio_reader_get_log_variants( $stream, $month );
    $max   = 0;

    foreach ( $files as $file ) {
        $basename = basename( $file );
        if ( preg_match( '/-(\d{3})\.log$/', $basename, $matches ) ) {
            $max = max( $max, (int) $matches[1] );
        }
    }

    return sprintf( '%03d', $max + 1 );
}

function wp_audio_reader_get_log_size_notice_key( $stream, $month ) {
    return $stream . '|' . $month;
}

function wp_audio_reader_add_log_size_notice( $stream, $month, $size, $limit ) {
    $key     = wp_audio_reader_get_log_size_notice_key( $stream, $month );
    $notices = get_transient( 'wp_audio_reader_log_size_notice' );

    if ( ! is_array( $notices ) ) {
        $notices = array();
    }

    $existing        = isset( $notices[ $key ] ) ? $notices[ $key ] : null;
    $notices[ $key ] = array(
        'stream' => $stream,
        'month'  => $month,
        'size'   => (int) $size,
        'limit'  => (int) $limit,
        'time'   => time(),
    );

    set_transient( 'wp_audio_reader_log_size_notice', $notices, DAY_IN_SECONDS );

    $settings = wp_audio_reader_get_logging_settings();

    if ( empty( $existing ) || (int) ( $existing['size'] ?? 0 ) !== (int) $size ) {
        war_log_admin(
            'WARN',
            __( 'Log file exceeded the configured size limit.', 'wp-audio-reader' ),
            array(
                'stream' => $stream,
                'month'  => $month,
                'size'   => (int) $size,
                'limit'  => (int) $limit,
            )
        );
    }

    if ( ! empty( $settings['size_alert_email'] ) ) {
        $email_key = 'wp_audio_reader_size_email_' . md5( $key );
        if ( ! get_transient( $email_key ) ) {
            $admin_email = get_option( 'admin_email' );
            if ( $admin_email ) {
                $subject = sprintf(
                    /* translators: %s: site name */
                    __( '[WP Audio Reader] Log size warning on %s', 'wp-audio-reader' ),
                    wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES )
                );

                $body_lines = array(
                    sprintf( __( 'Stream: %s', 'wp-audio-reader' ), $stream ),
                    sprintf( __( 'Month: %s', 'wp-audio-reader' ), $month ),
                    sprintf( __( 'Current size: %s MB', 'wp-audio-reader' ), number_format_i18n( (int) $size / 1048576, 2 ) ),
                    sprintf( __( 'Limit: %s MB', 'wp-audio-reader' ), number_format_i18n( (int) $limit / 1048576, 2 ) ),
                    __( 'The system attempted to rotate the file but it is still above the threshold.', 'wp-audio-reader' ),
                );

                wp_mail( $admin_email, $subject, implode( "\n", $body_lines ) );
            }
            set_transient( $email_key, 1, 6 * HOUR_IN_SECONDS );
        }
    }
}

function wp_audio_reader_get_log_size_notices() {
    $notices = get_transient( 'wp_audio_reader_log_size_notice' );

    if ( ! is_array( $notices ) ) {
        return array();
    }

    return $notices;
}

function wp_audio_reader_clear_log_size_notice( $stream, $month = null ) {
    $notices = get_transient( 'wp_audio_reader_log_size_notice' );

    if ( ! is_array( $notices ) || empty( $notices ) ) {
        return;
    }

    if ( null === $month ) {
        foreach ( array_keys( $notices ) as $key ) {
            if ( 0 === strpos( $key, $stream . '|' ) ) {
                unset( $notices[ $key ] );
            }
        }
    } else {
        $key = wp_audio_reader_get_log_size_notice_key( $stream, $month );
        unset( $notices[ $key ] );
    }

    if ( empty( $notices ) ) {
        delete_transient( 'wp_audio_reader_log_size_notice' );
    } else {
        set_transient( 'wp_audio_reader_log_size_notice', $notices, DAY_IN_SECONDS );
    }
}

/**
 * Rotate a log file when its size limit is exceeded.
 *
 * @param WP_Filesystem_Base $filesystem Filesystem instance.
 * @param string             $stream     Log stream.
 * @param string             $month      Year-month identifier.
 * @param int                $incoming   Bytes that will be appended.
 *
 * @return bool True when rotation occurred.
 */
function wp_audio_reader_maybe_rotate_stream( $filesystem, $stream, $month, $incoming = 0 ) {
    $settings = wp_audio_reader_get_logging_settings();
    $limit    = isset( $settings['max_file_size'] ) ? (int) $settings['max_file_size'] : 0;

    if ( $limit <= 0 ) {
        return false;
    }

    $path = wp_audio_reader_get_log_file_path( $stream, $month );

    if ( ! $filesystem->exists( $path ) ) {
        return false;
    }

    $current_size = (int) $filesystem->size( $path );
    if ( $current_size <= 0 && file_exists( $path ) ) {
        $current_size = (int) @filesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
    }

    if ( ( $current_size + (int) $incoming ) <= $limit ) {
        return false;
    }

    if ( wp_audio_reader_rotate_log_file( $filesystem, $stream, $month ) ) {
        return true;
    }

    wp_audio_reader_add_log_size_notice( $stream, $month, $current_size + (int) $incoming, $limit );

    return false;
}

/**
 * Move the active log file to a rotated filename.
 *
 * @param WP_Filesystem_Base $filesystem Filesystem instance.
 * @param string             $stream     Log stream.
 * @param string             $month      Year-month identifier.
 *
 * @return bool
 */
function wp_audio_reader_rotate_log_file( $filesystem, $stream, $month ) {
    $source = wp_audio_reader_get_log_file_path( $stream, $month );

    if ( ! $filesystem->exists( $source ) ) {
        return false;
    }

    $suffix = wp_audio_reader_get_next_log_suffix( $stream, $month );
    $target = wp_audio_reader_get_log_file_path( $stream, $month, $suffix );

    $moved = (bool) $filesystem->move( $source, $target, true );

    if ( $moved ) {
        wp_audio_reader_clear_log_size_notice( $stream, $month );
    }

    return $moved;
}

/**
 * Return the available log files grouped by stream and month.
 *
 * @return array
 */
function wp_audio_reader_get_available_log_months() {
    $result = array(
        'admin' => array(),
        'user'  => array(),
    );

    if ( ! wp_audio_reader_ensure_logs_directory() ) {
        return $result;
    }

    $info = wp_audio_reader_get_logs_dir();
    $dir  = trailingslashit( $info['path'] );

    foreach ( array( 'admin', 'user' ) as $stream ) {
        $pattern = $dir . sprintf( '%s-*.log', $stream );
        $files   = glob( $pattern );

        if ( empty( $files ) ) {
            continue;
        }

        foreach ( $files as $file ) {
            $basename = basename( $file );
            if ( preg_match( '/^' . preg_quote( $stream, '/' ) . '-(\d{4}-\d{2})(?:-\d{3})?\.log$/', $basename, $matches ) ) {
                $month = $matches[1];
                if ( ! isset( $result[ $stream ][ $month ] ) ) {
                    $result[ $stream ][ $month ] = array();
                }
                $result[ $stream ][ $month ][] = $file;
            }
        }

        if ( ! empty( $result[ $stream ] ) ) {
            krsort( $result[ $stream ] );
        }
    }

    return $result;
}

/**
 * Remove log files that exceed the configured retention period.
 *
 * @return array List of deleted files with stream/month context.
 */
function wp_audio_reader_cleanup_old_logs() {
    if ( ! wp_audio_reader_ensure_logs_directory() ) {
        return array();
    }

    $settings     = wp_audio_reader_get_logging_settings();
    $retention    = max( 1, absint( $settings['retention_months'] ?? 0 ) );
    $keep_months  = array();
    $current_time = current_time( 'timestamp', true );

    for ( $i = 0; $i < $retention; $i++ ) {
        $keep_months[] = gmdate( 'Y-m', strtotime( '-' . $i . ' months', $current_time ) );
    }

    $keep_months = array_unique( $keep_months );

    $filesystem = wp_audio_reader_get_filesystem();
    if ( ! $filesystem ) {
        return array();
    }

    $deleted    = array();
    $months_map = wp_audio_reader_get_available_log_months();

    foreach ( $months_map as $stream => $months ) {
        foreach ( $months as $month => $files ) {
            if ( in_array( $month, $keep_months, true ) ) {
                continue;
            }

            $removed_any = false;
            foreach ( $files as $file ) {
                if ( $filesystem->exists( $file ) && $filesystem->delete( $file ) ) {
                    $deleted[] = array(
                        'stream' => $stream,
                        'month'  => $month,
                        'file'   => $file,
                    );
                    $removed_any = true;
                }
            }

            if ( $removed_any ) {
                wp_audio_reader_clear_log_size_notice( $stream, $month );
            }
        }
    }

    return $deleted;
}

/**
 * Delete all log files associated with a given month.
 *
 * @param string $stream Log stream.
 * @param string $month  Year-month identifier.
 *
 * @return array|WP_Error Deleted files array or error instance.
 */
function wp_audio_reader_delete_log_month( $stream, $month ) {
    if ( ! in_array( $stream, array( 'admin', 'user' ), true ) ) {
        return new WP_Error( 'invalid_stream', __( 'Unknown log stream.', 'wp-audio-reader' ) );
    }

    if ( ! preg_match( '/^\d{4}-\d{2}$/', $month ) ) {
        return new WP_Error( 'invalid_month', __( 'Invalid month format.', 'wp-audio-reader' ) );
    }

    if ( ! wp_audio_reader_ensure_logs_directory() ) {
        return new WP_Error( 'log_dir_unavailable', __( 'Log directory is not available.', 'wp-audio-reader' ) );
    }

    $filesystem = wp_audio_reader_get_filesystem();
    if ( ! $filesystem ) {
        return new WP_Error( 'filesystem_unavailable', __( 'Unable to access the filesystem.', 'wp-audio-reader' ) );
    }

    $files = wp_audio_reader_get_log_variants( $stream, $month );
    if ( empty( $files ) ) {
        return new WP_Error( 'log_not_found', __( 'Log file not found.', 'wp-audio-reader' ) );
    }

    $deleted = array();
    foreach ( $files as $file ) {
        if ( $filesystem->exists( $file ) && $filesystem->delete( $file ) ) {
            $deleted[] = $file;
        }
    }

    if ( empty( $deleted ) ) {
        return new WP_Error( 'delete_failed', __( 'Unable to delete the requested log file.', 'wp-audio-reader' ) );
    }

    wp_audio_reader_clear_log_size_notice( $stream, $month );

    return $deleted;
}

/**
 * Rotate and clean logs as part of regular maintenance.
 *
 * @return array{
 *     rotated: array<int, array{stream:string, month:string}>,
 *     deleted: array<int, array{stream:string, month:string, file:string}>,
 * }
 */
function wp_audio_reader_rotate_logs() {
    if ( ! wp_audio_reader_ensure_logs_directory() ) {
        return array();
    }

    $filesystem = wp_audio_reader_get_filesystem();
    if ( ! $filesystem ) {
        return array();
    }

    $settings = wp_audio_reader_get_logging_settings();
    $limit    = isset( $settings['max_file_size'] ) ? (int) $settings['max_file_size'] : 0;

    if ( $limit <= 0 ) {
        return array();
    }

    $rotated    = array();
    $months_map = wp_audio_reader_get_available_log_months();

    foreach ( $months_map as $stream => $months ) {
        foreach ( $months as $month => $files ) {
            $base_path = wp_audio_reader_get_log_file_path( $stream, $month );
            if ( ! $filesystem->exists( $base_path ) ) {
                continue;
            }

            if ( wp_audio_reader_maybe_rotate_stream( $filesystem, $stream, $month ) ) {
                $rotated[] = array(
                    'stream' => $stream,
                    'month'  => $month,
                );
            }
        }
    }

    return $rotated;
}

function war_logs_maintenance() {
    $rotated = wp_audio_reader_rotate_logs();
    $deleted = wp_audio_reader_cleanup_old_logs();

    if ( ! empty( $rotated ) || ! empty( $deleted ) ) {
        war_log_admin(
            'INFO',
            __( 'Automated log maintenance completed.', 'wp-audio-reader' ),
            array(
                'action'  => 'maintenance',
                'rotated' => count( $rotated ),
                'deleted' => count( $deleted ),
            )
        );
    }

    return array(
        'rotated' => $rotated,
        'deleted' => $deleted,
    );
}

/**
 * Schedule the recurring maintenance event if needed.
 */
function wp_audio_reader_schedule_logs_cron() {
    if ( ! wp_next_scheduled( 'wp_audio_reader_logs_cron' ) ) {
        wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'wp_audio_reader_logs_cron' );
    }
}

/**
 * Remove the scheduled maintenance event.
 */
function wp_audio_reader_unschedule_logs_cron() {
    $timestamp = wp_next_scheduled( 'wp_audio_reader_logs_cron' );
    if ( $timestamp ) {
        wp_unschedule_event( $timestamp, 'wp_audio_reader_logs_cron' );
    }
}

add_action( 'wp_audio_reader_logs_cron', 'war_logs_maintenance' );
add_action( 'init', 'wp_audio_reader_schedule_logs_cron' );

function wp_audio_reader_log_general_settings_update( $old_value, $value, $option ) {
    war_log_admin(
        'INFO',
        __( 'General settings updated.', 'wp-audio-reader' ),
        array(
            'option'  => $option,
            'user_id' => get_current_user_id(),
        )
    );
}
add_action( 'update_option_wp_audio_reader_general', 'wp_audio_reader_log_general_settings_update', 10, 3 );

function wp_audio_reader_log_tts_settings_update( $old_value, $value, $option ) {
    war_log_admin(
        'INFO',
        __( 'TTS settings updated.', 'wp-audio-reader' ),
        array(
            'option'  => $option,
            'user_id' => get_current_user_id(),
        )
    );
}
add_action( 'update_option_wp_audio_reader_tts', 'wp_audio_reader_log_tts_settings_update', 10, 3 );

function wp_audio_reader_log_logs_settings_update( $old_value, $value, $option ) {
    war_log_admin(
        'INFO',
        __( 'Log settings updated.', 'wp-audio-reader' ),
        array(
            'option'  => $option,
            'user_id' => get_current_user_id(),
        )
    );
}
add_action( 'update_option_wp_audio_reader_logs', 'wp_audio_reader_log_logs_settings_update', 10, 3 );

/**
 * Map log levels to numeric values for comparison.
 *
 * @return array
 */
function wp_audio_reader_get_log_levels() {
    return array(
        'OFF'   => 0,
        'ERROR' => 1,
        'WARN'  => 2,
        'INFO'  => 3,
        'DEBUG' => 4,
    );
}

/**
 * Determine whether the provided level should be written.
 *
 * @param string $level Level for the log entry.
 *
 * @return bool
 */
function wp_audio_reader_should_log_level( $level ) {
    $levels   = wp_audio_reader_get_log_levels();
    $settings = wp_audio_reader_get_logging_settings();

    $current = isset( $levels[ $settings['debug_level'] ] ) ? $levels[ $settings['debug_level'] ] : $levels['INFO'];
    $target  = isset( $levels[ strtoupper( $level ) ] ) ? $levels[ strtoupper( $level ) ] : $levels['INFO'];

    if ( 0 === $current ) {
        return false;
    }

    return $target <= $current;
}

/**
 * Retrieve the IP address of the current user.
 *
 * @return string|null
 */
function wp_audio_reader_get_request_ip() {
    $candidates = array(
        'HTTP_CLIENT_IP',
        'HTTP_X_FORWARDED_FOR',
        'REMOTE_ADDR',
    );

    foreach ( $candidates as $key ) {
        if ( empty( $_SERVER[ $key ] ) ) {
            continue;
        }

        $value = wp_unslash( $_SERVER[ $key ] );

        if ( 'HTTP_X_FORWARDED_FOR' === $key ) {
            $parts = explode( ',', $value );
            $value = trim( $parts[0] );
        }

        if ( filter_var( $value, FILTER_VALIDATE_IP ) ) {
            return $value;
        }
    }

    return null;
}

function wp_audio_reader_get_current_user_role_label() {
    if ( ! is_user_logged_in() ) {
        return 'guest';
    }

    if ( current_user_can( 'manage_options' ) ) {
        return 'admin';
    }

    return 'subscriber';
}

/**
 * Anonymize an IP address if necessary.
 *
 * @param string|null $ip IP address.
 *
 * @return string|null
 */
function wp_audio_reader_maybe_anonymize_ip( $ip ) {
    if ( empty( $ip ) ) {
        return $ip;
    }

    $settings = wp_audio_reader_get_logging_settings();
    if ( empty( $settings['anonymize_ips'] ) ) {
        return $ip;
    }

    $hash = hash( 'sha256', $ip . wp_salt( 'nonce' ) );

    if ( ! $hash ) {
        return 'ANONYMIZED';
    }

    return 'ANON-' . substr( $hash, 0, 12 );
}

function wp_audio_reader_build_url_from_parts( $parts ) {
    $url = '';

    $raw_scheme = $parts['scheme'] ?? null;
    $scheme     = $raw_scheme ? strtolower( $raw_scheme ) : null;

    if ( $scheme ) {
        $url .= $raw_scheme;

        $schemes_with_slashes = array( 'http', 'https', 'ftp', 'ftps', 'sftp', 'ssh', 'ws', 'wss', 'file' );
        if ( isset( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || in_array( $scheme, $schemes_with_slashes, true ) ) {
            $url .= '://';
        } else {
            $url .= ':';
        }
    } elseif ( isset( $parts['host'] ) ) {
        $url .= '//';
    }

    if ( isset( $parts['user'] ) ) {
        $url .= $parts['user'];
    }

    if ( isset( $parts['pass'] ) ) {
        $url .= ':' . $parts['pass'];
    }

    if ( isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
        $url .= '@';
    }

    if ( isset( $parts['host'] ) ) {
        $url .= $parts['host'];
    }

    if ( isset( $parts['port'] ) ) {
        $url .= ':' . $parts['port'];
    }

    if ( isset( $parts['path'] ) ) {
        $url .= $parts['path'];
    }

    if ( isset( $parts['query'] ) && $parts['query'] !== '' ) {
        $url .= '?' . $parts['query'];
    }

    if ( isset( $parts['fragment'] ) ) {
        $url .= '#' . $parts['fragment'];
    }

    return $url;
}

function wp_audio_reader_redact_sensitive_string( $string, $keys ) {
    if ( empty( $keys ) || false === strpos( $string, '?' ) ) {
        return $string;
    }

    $parts = wp_parse_url( $string );
    if ( ! $parts || empty( $parts['query'] ) ) {
        return $string;
    }

    parse_str( $parts['query'], $params );
    $modified = false;

    foreach ( $params as $param_key => $param_value ) {
        if ( in_array( strtolower( $param_key ), $keys, true ) ) {
            $params[ $param_key ] = '***';
            $modified             = true;
        }
    }

    if ( ! $modified ) {
        return $string;
    }

    $parts['query'] = http_build_query( $params );

    return wp_audio_reader_build_url_from_parts( $parts );
}

function wp_audio_reader_redact_sensitive_value( $value, $keys ) {
    if ( empty( $keys ) ) {
        return $value;
    }

    if ( is_array( $value ) ) {
        foreach ( $value as $index => $item ) {
            $value[ $index ] = wp_audio_reader_redact_sensitive_value( $item, $keys );
        }

        return $value;
    }

    if ( is_object( $value ) ) {
        foreach ( $value as $property => $item ) {
            $value->$property = wp_audio_reader_redact_sensitive_value( $item, $keys );
        }

        return $value;
    }

    if ( is_string( $value ) ) {
        return wp_audio_reader_redact_sensitive_string( $value, $keys );
    }

    return $value;
}


/**
 * Flatten meta information into scalar strings for security scanning.
 *
 * @param mixed  $meta   Meta value.
 * @param string $prefix Key prefix.
 *
 * @return array
 */
function wp_audio_reader_flatten_security_meta( $meta, $prefix = 'meta' ) {
    $targets = array();

    if ( is_array( $meta ) || is_object( $meta ) ) {
        foreach ( (array) $meta as $key => $value ) {
            $child_prefix = is_string( $key ) ? $prefix . '.' . $key : $prefix;
            $targets      = array_merge( $targets, wp_audio_reader_flatten_security_meta( $value, $child_prefix ) );
        }

        return $targets;
    }

    if ( is_bool( $meta ) ) {
        $value = $meta ? 'true' : 'false';
    } elseif ( is_scalar( $meta ) ) {
        $value = (string) $meta;
    } else {
        $value = wp_json_encode( $meta );
    }

    if ( null === $value ) {
        return $targets;
    }

    $targets[] = array(
        'source' => $prefix,
        'value'  => $value,
    );

    return $targets;
}

/**
 * Collect text targets that should be scanned for security anomalies.
 *
 * @param array $entry Log entry.
 *
 * @return array
 */
function wp_audio_reader_collect_security_targets( $entry ) {
    $targets   = array();
    $message   = isset( $entry['message'] ) ? (string) $entry['message'] : '';
    $targets[] = array(
        'source' => 'message',
        'value'  => $message,
    );

    if ( isset( $entry['meta'] ) ) {
        $targets = array_merge( $targets, wp_audio_reader_flatten_security_meta( $entry['meta'] ) );
    }

    return $targets;
}

/**
 * Build a sanitized excerpt for alert messages.
 *
 * @param string $value Raw value.
 *
 * @return string
 */
function wp_audio_reader_build_security_excerpt( $value ) {
    $value = wp_strip_all_tags( $value );
    $value = preg_replace( '/\s+/', ' ', $value );

    return trim( wp_html_excerpt( $value, 160, '&hellip;' ) );
}

/**
 * Scan a log entry for suspicious patterns.
 *
 * @param array $entry Log entry.
 *
 * @return array
 */
function wp_audio_reader_scan_security_entry( $entry ) {
    $targets  = wp_audio_reader_collect_security_targets( $entry );
    $findings = array();

    foreach ( $targets as $target ) {
        $value  = $target['value'];
        $source = $target['source'];

        if ( '' === trim( (string) $value ) ) {
            continue;
        }

        $checks = array(
            'php'    => '/<\?(php|=)|\?>/i',
            'script' => '/<script\b/i',
            'path'   => '/\.\.(\\|\/)/',
            'binary' => '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',
            'base64' => '/(?:[A-Za-z0-9+\/]{48,}=+)/',
            'regex'  => '/preg_replace\s*\([^\)]*\/.*?e[\'\"]/i',
        );

        foreach ( $checks as $type => $pattern ) {
            if ( preg_match( $pattern, $value ) ) {
                $findings[] = array(
                    'type'    => $type,
                    'source'  => $source,
                    'excerpt' => wp_audio_reader_build_security_excerpt( $value ),
                );
            }
        }

        if ( stripos( $value, 'base64_decode' ) !== false ) {
            $findings[] = array(
                'type'    => 'base64',
                'source'  => $source,
                'excerpt' => wp_audio_reader_build_security_excerpt( $value ),
            );
        }

        if ( preg_match( '/eval\s*\(/i', $value ) ) {
            $findings[] = array(
                'type'    => 'php',
                'source'  => $source,
                'excerpt' => wp_audio_reader_build_security_excerpt( $value ),
            );
        }
    }

    return $findings;
}

/**
 * Retrieve configured alert email recipients.
 *
 * @return array
 */
function wp_audio_reader_get_alert_recipients() {
    $settings   = wp_audio_reader_get_logging_settings();
    $recipients = array();

    if ( ! empty( $settings['alert_emails'] ) ) {
        foreach ( (array) $settings['alert_emails'] as $email ) {
            if ( is_email( $email ) ) {
                $recipients[] = $email;
            }
        }
    }

    if ( empty( $recipients ) ) {
        $admin_email = get_option( 'admin_email' );
        if ( is_email( $admin_email ) ) {
            $recipients[] = $admin_email;
        }
    }

    return array_unique( $recipients );
}

/**
 * Determine whether a security email can be sent based on rate limiting.
 *
 * @return bool
 */
function wp_audio_reader_should_send_security_email() {
    $settings = wp_audio_reader_get_logging_settings();
    $limit    = max( 0, absint( $settings['alert_rate_limit'] ) );

    if ( $limit <= 0 ) {
        return false;
    }

    $blog_id = function_exists( 'get_current_blog_id' ) ? (int) get_current_blog_id() : 0;
    $key     = 'wp_audio_reader_alert_window_' . md5( get_site_url( null, '', 'display' ) . '|' . $blog_id );

    $record = get_transient( $key );
    $now    = time();

    if ( ! is_array( $record ) || ! isset( $record['start'], $record['count'] ) ) {
        $record = array(
            'start' => $now,
            'count' => 0,
        );
    }

    if ( ( $now - $record['start'] ) >= HOUR_IN_SECONDS ) {
        $record = array(
            'start' => $now,
            'count' => 0,
        );
    }

    if ( $record['count'] >= $limit ) {
        $remaining = max( 60, HOUR_IN_SECONDS - ( $now - $record['start'] ) );
        set_transient( $key, $record, $remaining );
        return false;
    }

    $record['count']++;
    $remaining = max( 60, HOUR_IN_SECONDS - ( $now - $record['start'] ) );
    set_transient( $key, $record, $remaining );

    return true;
}

/**
 * Send a security alert email.
 *
 * @param string $subject Subject line.
 * @param string $body    Email body.
 *
 * @return bool
 */
function wp_audio_reader_send_security_email( $subject, $body ) {
    $recipients = wp_audio_reader_get_alert_recipients();

    if ( empty( $recipients ) ) {
        return false;
    }

    return wp_mail( $recipients, $subject, $body );
}

/**
 * Handle a detected security alert.
 *
 * @param string $stream   Log stream.
 * @param array  $entry    Original log entry.
 * @param array  $findings Findings from the scanner.
 */
function wp_audio_reader_handle_security_alert( $stream, $entry, $findings ) {
    if ( empty( $findings ) ) {
        return;
    }

    $types   = array_unique( array_map( function( $finding ) {
        return $finding['type'];
    }, $findings ) );
    $summary = sprintf(
        /* translators: 1: log stream, 2: comma-separated indicator list */
        __( 'Security alert in %1$s log (%2$s).', 'wp-audio-reader' ),
        $stream,
        implode( ', ', $types )
    );

    $previous_state = wp_audio_reader_security_scanner();
    wp_audio_reader_security_scanner( false );
    war_log_admin(
        'ERROR',
        $summary,
        array(
            'stream'   => $stream,
            'findings' => $findings,
            'entry'    => array(
                'message'   => $entry['message'],
                'meta'      => $entry['meta'],
                'level'     => $entry['level'],
                'timestamp' => $entry['timestamp'],
            ),
        )
    );
    wp_audio_reader_security_scanner( $previous_state );

    set_transient(
        'wp_audio_reader_security_notice',
        sprintf(
            /* translators: %s: indicator list */
            __( 'Security alert detected: %s', 'wp-audio-reader' ),
            implode( ', ', $types )
        ),
        30 * MINUTE_IN_SECONDS
    );

    if ( wp_audio_reader_should_send_security_email() ) {
        $subject = sprintf(
            /* translators: %s: site name */
            __( '[WP Audio Reader] Security alert on %s', 'wp-audio-reader' ),
            wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES )
        );

        $lines = array(
            sprintf( __( 'Site: %s', 'wp-audio-reader' ), home_url() ),
            sprintf( __( 'Stream: %s', 'wp-audio-reader' ), $stream ),
            sprintf( __( 'Timestamp: %s', 'wp-audio-reader' ), $entry['timestamp'] ),
            sprintf( __( 'Level: %s', 'wp-audio-reader' ), $entry['level'] ),
            '',
            __( 'Detected indicators:', 'wp-audio-reader' ),
        );

        foreach ( $findings as $finding ) {
            $lines[] = sprintf(
                '- %1$s (%2$s): %3$s',
                ucfirst( $finding['type'] ),
                $finding['source'],
                $finding['excerpt']
            );
        }

        $lines[] = '';
        $lines[] = __( 'Message excerpt:', 'wp-audio-reader' );
        $lines[] = wp_audio_reader_build_security_excerpt( $entry['message'] );

        $body = implode( "
", $lines );
        wp_audio_reader_send_security_email( $subject, $body );
    } else {
        $prev = wp_audio_reader_security_scanner();
        wp_audio_reader_security_scanner( false );
        war_log_admin(
            'WARN',
            __( 'Security alert email suppressed due to rate limiting or disabled alerts.', 'wp-audio-reader' ),
            array(
                'stream'     => $stream,
                'indicators' => $types,
            )
        );
        wp_audio_reader_security_scanner( $prev );
    }
}

/**
 * Display a dismissible admin notice when a security alert occurs.
 */
function wp_audio_reader_display_security_notice() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $message = get_transient( 'wp_audio_reader_security_notice' );
    if ( ! $message ) {
        return;
    }

    echo '<div class="notice notice-error"><p>' . esc_html( $message ) . '</p></div>';
    delete_transient( 'wp_audio_reader_security_notice' );
}
add_action( 'admin_notices', 'wp_audio_reader_display_security_notice' );

/**
 * Core logging function shared between admin and user logs.
 *
 * @param string $stream  Stream type: admin|user.
 * @param string $level   Log level.
 * @param string $message Log message.
 * @param array  $meta    Additional data.
 *
 * @return bool
 */
function wp_audio_reader_write_log_entry( $stream, $level, $message, $meta = array() ) {
    if ( ! wp_audio_reader_should_log_level( $level ) ) {
        return false;
    }

    if ( ! wp_audio_reader_ensure_logs_directory() ) {
        return false;
    }

    $month    = gmdate( 'Y-m' );
    $filepath = wp_audio_reader_get_log_file_path( $stream, $month );

    $wp_filesystem = wp_audio_reader_get_filesystem();

    if ( ! $wp_filesystem ) {
        return false;
    }

    $user_id = get_current_user_id();
    $ip      = wp_audio_reader_maybe_anonymize_ip( wp_audio_reader_get_request_ip() );

    if ( ! is_array( $meta ) ) {
        $meta = array( 'raw_meta' => $meta );
    }

    $settings    = wp_audio_reader_get_logging_settings();
    $redact_keys = array_map( 'strtolower', (array) $settings['strip_sensitive_keys'] );
    $message     = wp_audio_reader_redact_sensitive_value( $message, $redact_keys );
    $meta        = wp_audio_reader_redact_sensitive_value( $meta, $redact_keys );

    $entry = array(
        'timestamp'      => wp_date( DATE_ATOM, current_time( 'timestamp', true ) ),
        'level'          => strtoupper( $level ),
        'message'        => wp_strip_all_tags( (string) $message ),
        'meta'           => $meta,
        'user_id'        => (int) $user_id,
        'ip'             => $ip,
        'plugin_version' => WP_AUDIO_READER_VERSION,
        'site_url'       => site_url(),
    );

    $json = wp_json_encode( $entry ) . "\n";

    if ( ! $json ) {
        return false;
    }

    if ( wp_audio_reader_security_scanner() ) {
        $findings = wp_audio_reader_scan_security_entry( $entry );
        if ( ! empty( $findings ) ) {
            wp_audio_reader_handle_security_alert( $stream, $entry, $findings );
        }
    }

    wp_audio_reader_maybe_rotate_stream( $wp_filesystem, $stream, $month, strlen( $json ) );
    $filepath = wp_audio_reader_get_log_file_path( $stream, $month );

    $existing = '';
    if ( $wp_filesystem->exists( $filepath ) ) {
        $existing = $wp_filesystem->get_contents( $filepath );
        if ( false === $existing ) {
            $existing = '';
        }
    }

    $result = $wp_filesystem->put_contents( $filepath, $existing . $json, FS_CHMOD_FILE );

    return (bool) $result;
}

/**
 * Retrieve an initialized WP_Filesystem instance.
 *
 * @return WP_Filesystem_Base|false
 */
function wp_audio_reader_get_filesystem() {
    global $wp_filesystem;

    if ( $wp_filesystem instanceof WP_Filesystem_Base ) {
        return $wp_filesystem;
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';

    if ( ! function_exists( 'WP_Filesystem' ) ) {
        return false;
    }

    WP_Filesystem();

    if ( $wp_filesystem instanceof WP_Filesystem_Base ) {
        return $wp_filesystem;
    }

    return false;
}

/**
 * Public logging helper for admin stream.
 *
 * @param string $level
 * @param string $message
 * @param array  $meta
 *
 * @return bool
 */
function war_log_admin( $level, $message, $meta = array() ) {
    return wp_audio_reader_write_log_entry( 'admin', $level, $message, $meta );
}

/**
 * Public logging helper for user stream.
 *
 * @param string $level
 * @param string $message
 * @param array  $meta
 *
 * @return bool
 */
function war_log_user( $level, $message, $meta = array() ) {
    return wp_audio_reader_write_log_entry( 'user', $level, $message, $meta );
}

/**
 * Append a simplified user activity entry to the user stream.
 *
 * @param array $data {
 *     @type string $event     Event type slug.
 *     @type string $player_id Player identifier.
 *     @type string $ip        IP address (already anonymized when needed).
 *     @type string $role      Role label.
 *     @type string $value     Optional value payload.
 *     @type string $client_ts Optional client-side timestamp.
 * }
 *
 * @return bool
 */
function wp_audio_reader_append_user_activity_log( $data ) {
    if ( ! wp_audio_reader_ensure_logs_directory() ) {
        return false;
    }

    $filesystem = wp_audio_reader_get_filesystem();
    if ( ! $filesystem ) {
        return false;
    }

    $event     = isset( $data['event'] ) ? sanitize_key( $data['event'] ) : '';
    $player_id = isset( $data['player_id'] ) ? sanitize_text_field( $data['player_id'] ) : '';
    $ip        = isset( $data['ip'] ) ? sanitize_text_field( $data['ip'] ) : '';
    $role      = isset( $data['role'] ) ? sanitize_text_field( $data['role'] ) : 'guest';
    $value     = isset( $data['value'] ) ? sanitize_text_field( $data['value'] ) : '';
    $client_ts = isset( $data['client_ts'] ) ? sanitize_text_field( $data['client_ts'] ) : '';

    if ( '' === $event || '' === $player_id ) {
        return false;
    }

    $timestamp = gmdate( 'Y-m-d H:i:s' );

    $parts = array(
        $timestamp,
        $ip ? $ip : 'ANONYMIZED',
        $role,
        'event=' . $event,
        'player=' . $player_id,
    );

    if ( '' !== $value ) {
        $parts[] = 'value=' . $value;
    }

    if ( '' !== $client_ts ) {
        $parts[] = 'client_ts=' . $client_ts;
    }

    $line     = implode( ' | ', $parts ) . "\n";
    $month    = gmdate( 'Y-m' );
    $incoming = strlen( $line );

    wp_audio_reader_maybe_rotate_stream( $filesystem, 'user', $month, $incoming );

    $filepath = wp_audio_reader_get_log_file_path( 'user', $month );
    $existing = '';

    if ( $filesystem->exists( $filepath ) ) {
        $existing = $filesystem->get_contents( $filepath );
        if ( false === $existing ) {
            $existing = '';
        }
    }

    $result = $filesystem->put_contents( $filepath, $existing . $line, FS_CHMOD_FILE );

    if ( ! $result ) {
        return false;
    }

    $settings = wp_audio_reader_get_logging_settings();
    $limit    = isset( $settings['max_file_size'] ) ? (int) $settings['max_file_size'] : 0;

    if ( $limit > 0 ) {
        $size = (int) $filesystem->size( $filepath );
        if ( $size > $limit ) {
            wp_audio_reader_add_log_size_notice( 'user', $month, $size, $limit );
        }
    }

    return true;
}

function wp_audio_reader_ajax_log_user_action() {
    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wp_audio_reader_log_action' ) ) {
        wp_send_json_error( array( 'message' => 'invalid_nonce' ), 403 );
    }

    $event = isset( $_POST['event_type'] ) ? sanitize_key( wp_unslash( $_POST['event_type'] ) ) : '';

    $allowed = array( 'play', 'pause', 'stop', 'volume', 'speed', 'toggle', 'skip' );
    if ( ! in_array( $event, $allowed, true ) ) {
        wp_send_json_error( array( 'message' => 'invalid_event' ), 400 );
    }

    $player_id = isset( $_POST['player_id'] ) ? sanitize_text_field( wp_unslash( $_POST['player_id'] ) ) : '';
    if ( '' === $player_id ) {
        wp_send_json_error( array( 'message' => 'missing_player' ), 400 );
    }

    $value     = isset( $_POST['value'] ) ? sanitize_text_field( wp_unslash( $_POST['value'] ) ) : '';
    $client_ts = isset( $_POST['timestamp'] ) ? sanitize_text_field( wp_unslash( $_POST['timestamp'] ) ) : '';

    $ip_raw = wp_audio_reader_get_request_ip();
    $ip     = $ip_raw ? wp_audio_reader_maybe_anonymize_ip( $ip_raw ) : 'ANONYMIZED';
    $role   = wp_audio_reader_get_current_user_role_label();

    $logged = wp_audio_reader_append_user_activity_log(
        array(
            'event'     => $event,
            'player_id' => $player_id,
            'ip'        => $ip,
            'role'      => $role,
            'value'     => $value,
            'client_ts' => $client_ts,
        )
    );

    if ( ! $logged ) {
        wp_send_json_error( array( 'message' => 'log_write_failed' ), 500 );
    }

    wp_send_json_success( array( 'status' => 'ok' ) );
}
add_action( 'wp_ajax_wp_audio_reader_log_action', 'wp_audio_reader_ajax_log_user_action' );
add_action( 'wp_ajax_nopriv_wp_audio_reader_log_action', 'wp_audio_reader_ajax_log_user_action' );
