<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WP_Audio_Reader_Logger {
    const MAX_BYTES = 5242880; // 5 MB

    /**
     * @var array<string,WP_Audio_Reader_Logger>
     */
    private static $instances = array();

    /**
     * @var array<string,int>
     */
    private $levels = array(
        'error'   => 0,
        'warning' => 1,
        'info'    => 2,
        'debug'   => 3,
    );

    /**
     * @var string
     */
    private $type = 'usage';

    /**
     * Absolute path to the active log file.
     *
     * @var string
     */
    private $log_file = '';

    private function __construct( $type = 'usage' ) {
        $this->type     = in_array( $type, array( 'usage', 'admin' ), true ) ? $type : 'usage';
        $this->log_file = $this->determine_log_file();
        $this->ensure_log_file();
    }

    /**
     * Returns a logger instance for the provided type.
     *
     * @param string $type
     * @return WP_Audio_Reader_Logger
     */
    public static function instance( $type = 'usage' ) {
        $type = in_array( $type, array( 'usage', 'admin' ), true ) ? $type : 'usage';

        if ( ! isset( self::$instances[ $type ] ) ) {
            self::$instances[ $type ] = new self( $type );
        }

        return self::$instances[ $type ];
    }

    /**
     * Clears cached instances so that log file paths can be recalculated after settings change.
     *
     * @param string|null $type
     * @return void
     */
    public static function reset( $type = null ) {
        if ( null === $type ) {
            self::$instances = array();
            return;
        }

        unset( self::$instances[ $type ] );
    }

    /**
     * Returns the default log file path for the requested type.
     *
     * @param string $type
     * @return string
     */
    public static function get_default_log_path( $type = 'usage' ) {
        $type    = in_array( $type, array( 'usage', 'admin' ), true ) ? $type : 'usage';
        $uploads = wp_upload_dir();

        if ( empty( $uploads['basedir'] ) || ! empty( $uploads['error'] ) ) {
            $base = trailingslashit( WP_CONTENT_DIR ) . 'uploads';
        } else {
            $base = $uploads['basedir'];
        }

        $dir  = trailingslashit( $base ) . 'wp-audio-reader-logs/';
        if ( 'admin' === $type ) {
            $file = 'wp-audio-reader-admin.log';
        } else {
            $file = 'wp-audio-reader-user.log';
        }

        return wp_normalize_path( $dir . $file );
    }

    /**
     * Detects the client IP in a static context.
     *
     * @return string
     */
    public static function detect_client_ip() {
        $candidates = array( 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );

        foreach ( $candidates as $key ) {
            if ( empty( $_SERVER[ $key ] ) ) {
                continue;
            }

            $raw = wp_unslash( $_SERVER[ $key ] );
            if ( 'HTTP_X_FORWARDED_FOR' === $key ) {
                $parts = explode( ',', $raw );
                $raw   = trim( $parts[0] );
            }

            $raw = trim( (string) $raw );
            if ( '' === $raw ) {
                continue;
            }

            $validated = filter_var( $raw, FILTER_VALIDATE_IP );
            if ( false !== $validated ) {
                return $validated;
            }
        }

        return '';
    }

    /**
     * Returns a hashed variant of the given IP (or detected IP if empty).
     *
     * @param string|null $ip
     * @return string
     */
    public static function hash_ip( $ip = null ) {
        if ( null === $ip || '' === $ip ) {
            $ip = self::detect_client_ip();
        }

        if ( '' === $ip ) {
            return '';
        }

        $salt = defined( 'NONCE_SALT' ) ? NONCE_SALT : wp_salt();
        return substr( hash( 'sha1', $ip . $salt ), 0, 16 );
    }

    private function determine_log_file() {
        $default = self::get_default_log_path( $this->type );
        $opts    = get_option( 'wp_audio_reader_general', array() );

        $key = ( 'admin' === $this->type ) ? 'admin_log_path' : 'log_path';
        $raw = isset( $opts[ $key ] ) ? trim( (string) $opts[ $key ] ) : '';

        return $this->sanitize_log_path( $raw, $default );
    }

    private function sanitize_log_path( $path, $default ) {
        if ( '' === $path || '0' === $path ) {
            return wp_normalize_path( $default );
        }

        // Support relative paths under wp-content.
        if ( 0 !== strpos( $path, '/' ) && ! preg_match( '#^[A-Z]:\\#i', $path ) ) {
            $path = trailingslashit( WP_CONTENT_DIR ) . ltrim( $path, '/' );
        }

        $normalized = wp_normalize_path( $path );
        $content    = wp_normalize_path( WP_CONTENT_DIR );

        if ( 0 !== strpos( $normalized, $content ) ) {
            return wp_normalize_path( $default );
        }

        return $normalized;
    }

    private function ensure_log_file() {
        $dir = dirname( $this->log_file );

        if ( ! file_exists( $dir ) ) {
            wp_mkdir_p( $dir );
        }

        $this->ensure_directory_protection( $dir );

        $legacy_files = array();

        if ( 'admin' === $this->type ) {
            $legacy_files[] = trailingslashit( $dir ) . 'admin-audit.log';
            $legacy_files[] = trailingslashit( WP_CONTENT_DIR ) . 'admin-audit.log';
            $legacy_files[] = trailingslashit( WP_CONTENT_DIR ) . 'uploads/wp-audio-reader/admin-audit.log';
            $legacy_files[] = trailingslashit( WP_CONTENT_DIR ) . 'uploads/wp-audio-reader-logs/admin-audit.log';
        } else {
            $legacy_files[] = trailingslashit( $dir ) . 'wp-audio-reader.log';
            $legacy_files[] = trailingslashit( WP_CONTENT_DIR ) . 'wp-audio-reader.log';
            $legacy_files[] = trailingslashit( WP_CONTENT_DIR ) . 'uploads/wp-audio-reader/wp-audio-reader.log';
            $legacy_files[] = trailingslashit( WP_CONTENT_DIR ) . 'uploads/wp-audio-reader-logs/wp-audio-reader.log';
        }

        foreach ( $legacy_files as $legacy ) {
            $legacy = wp_normalize_path( $legacy );
            if ( file_exists( $legacy ) && ! file_exists( $this->log_file ) ) {
                @rename( $legacy, $this->log_file );
                break;
            }
        }

        if ( ! file_exists( $this->log_file ) ) {
            @touch( $this->log_file );
        }
    }

    private function ensure_directory_protection( $dir ) {
        $dir = trailingslashit( $dir );

        $index = $dir . 'index.html';
        if ( ! file_exists( $index ) ) {
            file_put_contents( $index, '' );
        }

        $htaccess = $dir . '.htaccess';
        if ( ! file_exists( $htaccess ) ) {
            $rule = "Require all denied\n";
            if ( strpos( $_SERVER['SERVER_SOFTWARE'] ?? '', 'IIS' ) !== false ) {
                $rule = "Deny from all\n";
            }
            file_put_contents( $htaccess, $rule );
        }

        $web_config = $dir . 'web.config';
        if ( ! file_exists( $web_config ) ) {
            $contents = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<configuration>
    <system.webServer>
        <authorization>
            <deny users="*" />
        </authorization>
    </system.webServer>
</configuration>
XML;
            file_put_contents( $web_config, $contents );
        }
    }

    /**
     * Writes a log entry if the requested level passes the configured threshold.
     *
     * @param string $level
     * @param string $context
     * @param array  $data
     * @return void
     */
    public function write( $level, $context, array $data = array() ) {
        $level   = strtolower( $level );
        $context = sanitize_key( $context );

        if ( ! isset( $this->levels[ $level ] ) ) {
            $level = 'info';
        }

        $threshold = $this->get_threshold();
        if ( $this->levels[ $level ] > $threshold ) {
            return;
        }

        $this->ensure_log_file();
        $this->maybe_rotate();

        $timestamp = current_time( 'Y-m-d H:i:s' );

        if ( empty( $data['decision'] ) && isset( $_REQUEST['decision'] ) ) {
            $data['decision'] = sanitize_key( wp_unslash( $_REQUEST['decision'] ) );
        }

        if ( empty( $data['ip'] ) ) {
            $data['ip'] = self::detect_client_ip();
        }

        if ( empty( $data['ip_hash'] ) ) {
            $data['ip_hash'] = self::hash_ip( $data['ip'] ?? null );
        }

        if ( empty( $data['user_agent'] ) && ! empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
            $data['user_agent'] = wp_strip_all_tags( substr( $_SERVER['HTTP_USER_AGENT'], 0, 255 ) );
        }

        if ( empty( $data['referer'] ) && ! empty( $_SERVER['HTTP_REFERER'] ) ) {
            $data['referer'] = esc_url_raw( $_SERVER['HTTP_REFERER'] );
        }

        if ( empty( $data['user_login'] ) && function_exists( 'wp_get_current_user' ) ) {
            $user = wp_get_current_user();
            if ( $user && $user->exists() ) {
                $data['user_login'] = $user->user_login;
                if ( empty( $data['user_id'] ) ) {
                    $data['user_id'] = $user->ID;
                }
            }
        }

        $data = $this->apply_privacy_rules( $data );

        $line  = sprintf( '%s [%s] [%s]', $timestamp, strtoupper( $level ), $context );
        $pairs = $this->format_data_pairs( $data );
        if ( $pairs ) {
            $line .= ' ' . $pairs;
        }
        $line .= "\n";

        file_put_contents( $this->log_file, $line, FILE_APPEND | LOCK_EX );

        if ( 'usage' === $this->type ) {
            $this->maybe_trigger_alert( $level );
        }
    }

    /**
     * Applies privacy preferences to the payload.
     *
     * @param array $data
     * @return array
     */
    private function apply_privacy_rules( array $data ) {
        if ( 'usage' !== $this->type ) {
            return $data;
        }

        $opts        = get_option( 'wp_audio_reader_general', array() );
        $privacy_key = isset( $opts['log_privacy'] ) ? $opts['log_privacy'] : 'off';
        $privacy_key = in_array( $privacy_key, array( 'off', 'hash', 'full' ), true ) ? $privacy_key : 'off';

        if ( 'full' === $privacy_key ) {
            unset( $data['ip'], $data['ip_hash'], $data['user_agent'], $data['referer'], $data['client_id'], $data['user_id'], $data['user_login'] );
        } elseif ( 'hash' === $privacy_key ) {
            $data['ip_hash'] = isset( $data['ip_hash'] ) ? $data['ip_hash'] : self::hash_ip( $data['ip'] ?? null );
            unset( $data['ip'] );
        }

        return $data;
    }

    /**
     * Builds a quick summary (levels + decision counts) from the provided entries.
     *
     * @param string[] $lines
     * @return array{
     *     total:int,
     *     levels:array<string,int>,
     *     decisions:array<string,int>
     * }
     */
    public function get_summary( array $lines ) {
        $summary = array(
            'total'     => 0,
            'levels'    => array(
                'error'   => 0,
                'warning' => 0,
                'info'    => 0,
                'debug'   => 0,
            ),
            'decisions' => array(),
        );

        foreach ( $lines as $line ) {
            $line = trim( (string) $line );
            if ( '' === $line ) {
                continue;
            }

            $summary['total']++;

            if ( preg_match( '/\[(ERROR|WARNING|INFO|DEBUG)\]/', $line, $level_match ) ) {
                $level_key = strtolower( $level_match[1] );
                if ( isset( $summary['levels'][ $level_key ] ) ) {
                    $summary['levels'][ $level_key ]++;
                }
            }

            if ( preg_match( '/decision=([a-z0-9_\-]+)/i', $line, $decision_match ) ) {
                $decision_key = strtolower( $decision_match[1] );
                if ( ! isset( $summary['decisions'][ $decision_key ] ) ) {
                    $summary['decisions'][ $decision_key ] = 0;
                }
                $summary['decisions'][ $decision_key ]++;
            }
        }

        if ( $summary['decisions'] ) {
            arsort( $summary['decisions'] );
        }

        return $summary;
    }

    /**
     * Returns the numeric threshold for the current log level.
     *
     * @return int
     */
    private function get_threshold() {
        $opts = get_option( 'wp_audio_reader_general', array() );
        $key  = ( 'admin' === $this->type ) ? 'admin_log_level' : 'log_level';
        $val  = isset( $opts[ $key ] ) ? strtolower( $opts[ $key ] ) : 'info';

        if ( 'off' === $val ) {
            return -1;
        }

        if ( ! isset( $this->levels[ $val ] ) ) {
            $val = 'info';
        }

        return $this->levels[ $val ];
    }

    /**
     * Reads the last $limit lines from the log file with optional filters.
     *
     * @param array $args
     * @return string[]
     */
    public function get_entries( $args = array() ) {
        $defaults = array(
            'limit'    => 200,
            'levels'   => array(),
            'contains' => '',
            'decision' => '',
        );
        $args     = wp_parse_args( $args, $defaults );

        if ( ! file_exists( $this->log_file ) ) {
            return array();
        }

        $limit    = max( 1, absint( $args['limit'] ) );
        $levels   = array();
        $contains = $args['contains'] ? strtolower( $args['contains'] ) : '';
        $decision = $args['decision'] ? strtolower( $args['decision'] ) : '';

        if ( ! empty( $args['levels'] ) ) {
            foreach ( (array) $args['levels'] as $lvl ) {
                $lvl = strtolower( $lvl );
                if ( isset( $this->levels[ $lvl ] ) ) {
                    $levels[] = strtoupper( $lvl );
                }
            }
        }

        $entries = array();

        try {
            $file = new SplFileObject( $this->log_file, 'r' );
            $file->seek( PHP_INT_MAX );
            $line_number = $file->key();

            for ( $line_number; $line_number >= 0 && count( $entries ) < $limit; $line_number-- ) {
                $file->seek( $line_number );
                $line = rtrim( (string) $file->current() );
                if ( '' === $line ) {
                    continue;
                }

                if ( $levels ) {
                    if ( ! preg_match( '/\[(ERROR|WARNING|INFO|DEBUG)\]/', $line, $match ) ) {
                        continue;
                    }

                    if ( ! in_array( $match[1], $levels, true ) ) {
                        continue;
                    }
                }

                if ( $contains && false === stripos( $line, $contains ) ) {
                    continue;
                }

                if ( $decision && false === stripos( $line, 'decision=' . $decision ) ) {
                    continue;
                }

                $entries[] = $line;
            }
        } catch ( Exception $e ) {
            return array();
        }

        return array_reverse( $entries );
    }

    public function clear() {
        $this->ensure_log_file();
        $handle = fopen( $this->log_file, 'w' );
        if ( $handle ) {
            fclose( $handle );
        }
    }

    public function stream_download() {
        if ( ! file_exists( $this->log_file ) ) {
            return;
        }

        header( 'Content-Type: text/plain; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="' . basename( $this->log_file ) . '"' );
        header( 'Content-Length: ' . filesize( $this->log_file ) );
        readfile( $this->log_file );
    }

    public function stream_archive( $basename ) {
        $path = $this->resolve_archive_path( $basename );
        if ( ! $path || ! file_exists( $path ) ) {
            return false;
        }

        header( 'Content-Type: text/plain; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="' . basename( $path ) . '"' );
        header( 'Content-Length: ' . filesize( $path ) );
        readfile( $path );

        return true;
    }

    public function delete_archive( $basename ) {
        $path = $this->resolve_archive_path( $basename );
        if ( ! $path || ! file_exists( $path ) ) {
            return false;
        }

        return (bool) @unlink( $path );
    }

    public function get_archives() {
        $pattern = $this->log_file . '.*';
        $files   = glob( $pattern );
        if ( ! $files ) {
            return array();
        }

        $archives      = array();
        $base_filename = basename( $this->log_file ) . '.';

        foreach ( $files as $file ) {
            if ( ! is_file( $file ) ) {
                continue;
            }

            $basename = basename( $file );
            if ( 0 !== strpos( $basename, $base_filename ) ) {
                continue;
            }

            $size = filesize( $file );
            $time = filemtime( $file );

            $archives[] = array(
                'basename' => $basename,
                'path'     => $file,
                'size'     => false !== $size ? (int) $size : 0,
                'modified' => false !== $time ? (int) $time : 0,
            );
        }

        usort(
            $archives,
            function ( $a, $b ) {
                return $b['modified'] <=> $a['modified'];
            }
        );

        return $archives;
    }

    public function get_log_path() {
        return $this->log_file;
    }

    public function get_type() {
        return $this->type;
    }

    private function maybe_rotate() {
        if ( ! file_exists( $this->log_file ) ) {
            return;
        }

        clearstatcache( true, $this->log_file );
        $size = filesize( $this->log_file );
        if ( $size < self::MAX_BYTES ) {
            return;
        }

        $suffix  = date( 'Ymd-His' );
        $archive = $this->log_file . '.' . $suffix;

        @rename( $this->log_file, $archive );
        $notice = sprintf(
            "%s [INFO] [logger] file_rotated archive=%s size=%d\n",
            current_time( 'Y-m-d H:i:s' ),
            basename( $archive ),
            (int) $size
        );
        file_put_contents( $this->log_file, $notice, FILE_APPEND | LOCK_EX );

        $this->prune_archives();
    }

    private function prune_archives() {
        $limit = $this->get_retention_limit();
        if ( $limit <= 0 ) {
            return;
        }

        $archives = $this->get_archives();
        if ( count( $archives ) <= $limit ) {
            return;
        }

        $excess = array_slice( $archives, $limit );
        foreach ( $excess as $archive ) {
            @unlink( $archive['path'] );
        }
    }

    private function get_retention_limit() {
        $opts = get_option( 'wp_audio_reader_general', array() );
        $key  = ( 'admin' === $this->type ) ? 'admin_log_retention' : 'log_retention';
        $val  = isset( $opts[ $key ] ) ? absint( $opts[ $key ] ) : 0;
        return $val;
    }

    private function format_data_pairs( array $data ) {
        $parts = array();
        foreach ( $data as $key => $value ) {
            if ( is_null( $value ) ) {
                continue;
            }

            $key = sanitize_key( $key );
            if ( '' === $key ) {
                continue;
            }

            if ( is_scalar( $value ) ) {
                $value = $this->sanitize_scalar( $value );
            } else {
                $value = wp_json_encode( $value );
            }

            $parts[] = sprintf( '%s=%s', $key, $value );
        }

        return implode( ' ', $parts );
    }

    private function sanitize_scalar( $value ) {
        if ( is_bool( $value ) ) {
            return $value ? 'true' : 'false';
        }

        if ( is_numeric( $value ) ) {
            return (string) $value;
        }

        $value = (string) $value;
        $value = wp_check_invalid_utf8( $value );
        $value = preg_replace( '/[\x00-\x1F\x7F]/', '', $value );
        $value = wp_strip_all_tags( $value );
        $value = preg_replace( '/\s+/', ' ', $value );
        $value = trim( $value );

        if ( function_exists( 'mb_strlen' ) && function_exists( 'mb_substr' ) ) {
            if ( mb_strlen( $value, 'UTF-8' ) > 500 ) {
                $value = mb_substr( $value, 0, 500, 'UTF-8' );
            }
        } elseif ( strlen( $value ) > 500 ) {
            $value = substr( $value, 0, 500 );
        }

        return $value;
    }

    private function resolve_archive_path( $basename ) {
        $basename = basename( (string) $basename );
        if ( '' === $basename ) {
            return '';
        }

        $expected_prefix = basename( $this->log_file ) . '.';
        if ( 0 !== strpos( $basename, $expected_prefix ) ) {
            return '';
        }

        return trailingslashit( dirname( $this->log_file ) ) . $basename;
    }

    private function maybe_trigger_alert( $level ) {
        if ( 'error' !== $level ) {
            return;
        }

        $opts = get_option( 'wp_audio_reader_general', array() );
        if ( empty( $opts['log_alert_enabled'] ) ) {
            return;
        }

        $threshold = isset( $opts['log_alert_threshold'] ) ? absint( $opts['log_alert_threshold'] ) : 0;
        $window    = isset( $opts['log_alert_window'] ) ? absint( $opts['log_alert_window'] ) : 0;
        $cooldown  = isset( $opts['log_alert_cooldown'] ) ? absint( $opts['log_alert_cooldown'] ) : 30;

        if ( $threshold <= 0 || $window <= 0 ) {
            return;
        }

        $now    = time();
        $cutoff = $now - ( $window * 60 );

        $queue = get_transient( 'wp_audio_reader_alert_queue' );
        if ( ! is_array( $queue ) ) {
            $queue = array();
        }

        $queue[] = $now;
        $queue   = array_filter(
            $queue,
            function ( $timestamp ) use ( $cutoff ) {
                return (int) $timestamp >= $cutoff;
            }
        );

        set_transient( 'wp_audio_reader_alert_queue', $queue, $window * 60 );

        if ( count( $queue ) < $threshold ) {
            return;
        }

        $last_sent = (int) get_transient( 'wp_audio_reader_alert_last_sent' );
        if ( $last_sent && ( $now - $last_sent ) < max( $cooldown * 60, 300 ) ) {
            return;
        }

        $recipients_raw = isset( $opts['log_alert_recipients'] ) ? (string) $opts['log_alert_recipients'] : '';
        $recipients     = preg_split( '/[\s,;]+/', $recipients_raw, -1, PREG_SPLIT_NO_EMPTY );
        $emails         = array();

        foreach ( (array) $recipients as $recipient ) {
            $recipient = trim( $recipient );
            if ( is_email( $recipient ) ) {
                $emails[] = $recipient;
            }
        }

        if ( empty( $emails ) ) {
            return;
        }

        $site_name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
        $subject   = sprintf( __( '[Audio Reader] Error spike detected on %s', 'wp-audio-reader' ), $site_name );

        $body  = __( 'The Audio Reader usage log recorded multiple error-level events.', 'wp-audio-reader' ) . "\n\n";
        $body .= sprintf( __( 'Count in the last %1$d minutes: %2$d', 'wp-audio-reader' ), $window, count( $queue ) ) . "\n";
        $body .= sprintf( __( 'Threshold: %s', 'wp-audio-reader' ), $threshold ) . "\n";
        $body .= sprintf( __( 'Site: %s', 'wp-audio-reader' ), home_url() ) . "\n";
        $body .= __( 'Visit the Audio Reader → Logs screen for details.', 'wp-audio-reader' ) . "\n";

        wp_mail( $emails, $subject, $body );
        set_transient( 'wp_audio_reader_alert_last_sent', $now, max( $cooldown * 60, 300 ) );
    }
}
