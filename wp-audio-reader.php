<?php
/*
Plugin Name: WP Audio Reader by TavIR
Description: Adds MP3 audio playback to posts and pages with floating player and multilingual support.
Version: 2.13
Author: TavIR (Robert Cseh)
Text Domain: wp-audio-reader
*/

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'WP_AUDIO_READER_VERSION', '2.13' );
define( 'WP_AUDIO_READER_PATH', plugin_dir_path(__FILE__) );
define( 'WP_AUDIO_READER_URL', plugin_dir_url(__FILE__) );

// Nyelvi fájlok betöltése
function wp_audio_reader_load_textdomain() {
    load_plugin_textdomain( 'wp-audio-reader', false, dirname( plugin_basename(__FILE__) ) . '/languages/' );
}
add_action( 'plugins_loaded', 'wp_audio_reader_load_textdomain' );

// Fájlok
require_once WP_AUDIO_READER_PATH . 'includes/class-wp-audio-reader-logger.php';
require_once WP_AUDIO_READER_PATH . 'admin/general.php';
require_once WP_AUDIO_READER_PATH . 'admin/help.php';
require_once WP_AUDIO_READER_PATH . 'admin/logs.php';
require_once WP_AUDIO_READER_PATH . 'admin/admin-log.php';
require_once WP_AUDIO_READER_PATH . 'frontend/player.php';
// 1.35: Új TTS admin oldal
require_once WP_AUDIO_READER_PATH . 'admin/tts.php';

function wp_audio_reader_logger( $type = 'usage' ) {
    return WP_Audio_Reader_Logger::instance( $type );
}

function wp_audio_reader_usage_logger() {
    return wp_audio_reader_logger( 'usage' );
}

function wp_audio_reader_admin_logger() {
    return wp_audio_reader_logger( 'admin' );
}

function wp_audio_reader_truncate_text( $text, $length ) {
    $text   = (string) $text;
    $length = (int) $length;

    if ( $length <= 0 ) {
        return '';
    }

    if ( function_exists( 'mb_strlen' ) && function_exists( 'mb_substr' ) ) {
        if ( mb_strlen( $text, 'UTF-8' ) > $length ) {
            $text = mb_substr( $text, 0, $length, 'UTF-8' );
        }
    } elseif ( strlen( $text ) > $length ) {
        $text = substr( $text, 0, $length );
    }

    return trim( $text );
}

function wp_audio_reader_is_safe_log_value( $value ) {
    if ( is_array( $value ) || is_object( $value ) ) {
        return false;
    }

    if ( is_bool( $value ) || is_numeric( $value ) ) {
        return true;
    }

    $value = (string) $value;
    $value = wp_check_invalid_utf8( $value );

    if ( '' === $value ) {
        return true;
    }

    if ( preg_match( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value ) ) {
        return false;
    }

    $lower = strtolower( $value );
    if ( false !== strpos( $lower, '<?' ) || false !== strpos( $lower, '?>' ) ) {
        return false;
    }

    if ( preg_match( '#<(?:script|style|iframe|object|embed|img|svg)[^>]*>#i', $value ) ) {
        return false;
    }

    return true;
}

function wp_audio_reader_validate_log_payload( array $data ) {
    foreach ( $data as $value ) {
        if ( is_array( $value ) ) {
            if ( ! wp_audio_reader_validate_log_payload( $value ) ) {
                return false;
            }
            continue;
        }

        if ( ! wp_audio_reader_is_safe_log_value( $value ) ) {
            return false;
        }
    }

    return true;
}

function wp_audio_reader_log_admin_event( $event, $extra = array(), $level = 'info' ) {
    $logger = wp_audio_reader_admin_logger();
    if ( ! $logger ) {
        return;
    }

    $event = sanitize_key( $event );
    if ( '' === $event ) {
        $event = 'unknown';
    }

    $user_id    = 0;
    $user_login = '';
    if ( function_exists( 'wp_get_current_user' ) ) {
        $user = wp_get_current_user();
        if ( $user && $user->exists() ) {
            $user_id    = $user->ID;
            $user_login = $user->user_login;
        }
    }

    $payload = array_merge(
        array(
            'event'      => $event,
            'user_id'    => $user_id,
            'user_login' => $user_login,
            'ip_hash'    => WP_Audio_Reader_Logger::hash_ip(),
        ),
        (array) $extra
    );

    $logger->write( $level, 'admin', $payload );
}

function wp_audio_reader_summarize_option_value( $value ) {
    if ( is_array( $value ) || is_object( $value ) ) {
        $value = wp_json_encode( $value );
    } elseif ( is_bool( $value ) ) {
        $value = $value ? '1' : '0';
    }

    $value = wp_strip_all_tags( (string) $value );
    $value = preg_replace( '/\s+/', ' ', $value );
    if ( strlen( $value ) > 80 ) {
        $value = substr( $value, 0, 77 ) . '…';
    }

    return $value === '' ? '(empty)' : $value;
}

function wp_audio_reader_after_general_update( $old_value, $value ) {
    WP_Audio_Reader_Logger::reset();

    $old_value = is_array( $old_value ) ? $old_value : array();
    $value     = is_array( $value ) ? $value : array();

    $keys    = array_keys( array_merge( $old_value, $value ) );
    $changes = array();

    foreach ( $keys as $key ) {
        $safe_key = sanitize_key( $key );
        $old      = $old_value[ $key ] ?? '';
        $new      = $value[ $key ] ?? '';

        if ( $old === $new ) {
            continue;
        }

        $changes[] = sprintf(
            '%s:%s→%s',
            $safe_key,
            wp_audio_reader_summarize_option_value( $old ),
            wp_audio_reader_summarize_option_value( $new )
        );
    }

    if ( $changes ) {
        wp_audio_reader_log_admin_event(
            'settings_updated',
            array(
                'count'   => count( $changes ),
                'changes' => implode( ' | ', $changes ),
            )
        );
    } else {
        wp_audio_reader_log_admin_event(
            'settings_saved',
            array( 'count' => 0 )
        );
    }
}
add_action( 'update_option_wp_audio_reader_general', 'wp_audio_reader_after_general_update', 10, 2 );

// Admin menü (központilag)
function wp_audio_reader_add_admin_menu() {
    // Főmenü: a General oldalra mutat
    add_menu_page(
        __( 'Audio Reader', 'wp-audio-reader' ),
        __( 'Audio Reader', 'wp-audio-reader' ),
        'manage_options',
        'wp_audio_reader', // top-level slug
        'wp_audio_reader_render_general_page',
        'dashicons-megaphone'
    );

    // General (a top-levelre mutató első almenü)
    add_submenu_page(
        'wp_audio_reader',
        __( 'General', 'wp-audio-reader' ),
        __( 'General', 'wp-audio-reader' ),
        'manage_options',
        'wp_audio_reader',
        'wp_audio_reader_render_general_page'
    );

    // 1.35: Új almenü a TTS Settings oldalhoz
    add_submenu_page(
        'wp_audio_reader',
        __( 'TTS Settings', 'wp-audio-reader' ),
        __( 'TTS Settings', 'wp-audio-reader' ),
        'manage_options',
        'wp_audio_reader_tts',
        'wp_audio_reader_render_tts_page'
    );


    add_submenu_page(
        'wp_audio_reader',
        __( 'Logs', 'wp-audio-reader' ),
        __( 'Logs', 'wp-audio-reader' ),
        'manage_options',
        'wp_audio_reader_logs',
        'wp_audio_reader_render_logs_page'
    );

    add_submenu_page(
        'wp_audio_reader',
        __( 'Admin Log', 'wp-audio-reader' ),
        __( 'Admin Log', 'wp-audio-reader' ),
        'manage_options',
        'wp_audio_reader_admin_log',
        'wp_audio_reader_render_admin_log_page'
    );

    // Help
    add_submenu_page(
        'wp_audio_reader',
        __( 'Help', 'wp-audio-reader' ),
        __( 'Help', 'wp-audio-reader' ),
        'manage_options',
        'wp_audio_reader_help',
        'wp_audio_reader_render_help_page'
    );
}
add_action( 'admin_menu', 'wp_audio_reader_add_admin_menu' );

// Admin assetek
function wp_audio_reader_enqueue_admin_assets($hook) {
    if ( strpos($hook, 'wp_audio_reader') !== false ) {
        wp_enqueue_style('wp-audio-reader-admin', WP_AUDIO_READER_URL . 'assets/css/admin.css', array(), WP_AUDIO_READER_VERSION);
        wp_enqueue_script('wp-audio-reader-admin', WP_AUDIO_READER_URL . 'assets/js/admin.js', array('jquery'), WP_AUDIO_READER_VERSION, true);
    }
}
add_action('admin_enqueue_scripts','wp_audio_reader_enqueue_admin_assets');

// Frontend assetek
function wp_audio_reader_enqueue_frontend_assets() {
    wp_enqueue_style('wp-audio-reader-frontend', WP_AUDIO_READER_URL . 'assets/css/frontend.css', array(), WP_AUDIO_READER_VERSION);
    wp_enqueue_script('wp-audio-reader-frontend', WP_AUDIO_READER_URL . 'assets/js/frontend.js', array(), WP_AUDIO_READER_VERSION, true);

    $opts           = get_option( 'wp_audio_reader_general', array() );
    $log_level      = isset( $opts['log_level'] ) ? strtolower( $opts['log_level'] ) : 'info';
    $allowed_levels = array( 'off', 'error', 'warning', 'info', 'debug' );
    if ( ! in_array( $log_level, $allowed_levels, true ) ) {
        $log_level = 'error';
    }
    $enabled = ( 'off' !== $log_level );
    $privacy = isset( $opts['log_privacy'] ) ? strtolower( $opts['log_privacy'] ) : 'off';
    $allowed_privacy = array( 'off', 'hash', 'full' );
    if ( ! in_array( $privacy, $allowed_privacy, true ) ) {
        $privacy = 'off';
    }

    wp_localize_script(
        'wp-audio-reader-frontend',
        'wpAudioReaderLog',
        array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'wp_audio_reader_log_event' ),
            'enabled'  => $enabled,
            'level'    => $log_level,
            'privacy'  => $privacy,
        )
    );
}
add_action('wp_enqueue_scripts','wp_audio_reader_enqueue_frontend_assets');

function wp_audio_reader_handle_log_event() {
    if ( ! wp_audio_reader_usage_logger() ) {
        wp_send_json_error();
    }

    $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'wp_audio_reader_log_event' ) ) {
        wp_send_json_error( array( 'message' => 'invalid_nonce' ), 403 );
    }

    $payload_raw = isset( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : '';
    $payload     = json_decode( $payload_raw, true );

    if ( ! is_array( $payload ) ) {
        wp_send_json_error( array( 'message' => 'invalid_payload' ), 400 );
    }

    $allowed_levels = array( 'error', 'warning', 'info', 'debug' );
    $level          = isset( $payload['level'] ) ? strtolower( sanitize_key( $payload['level'] ) ) : 'info';
    if ( ! in_array( $level, $allowed_levels, true ) ) {
        $level = 'info';
    }

    $context = isset( $payload['context'] ) ? sanitize_key( $payload['context'] ) : 'frontend';

    $client_id = isset( $payload['clientId'] ) ? sanitize_text_field( $payload['clientId'] ) : '';
    if ( $client_id ) {
        $client_id = preg_replace( '/[^a-z0-9\-_.:]/i', '', $client_id );
        $client_id = wp_audio_reader_truncate_text( $client_id, 64 );
    }

    $user_agent = isset( $payload['userAgent'] ) ? wp_strip_all_tags( substr( $payload['userAgent'], 0, 255 ) ) : '';

    $details = isset( $payload['details'] ) ? sanitize_textarea_field( $payload['details'] ) : '';
    if ( $details ) {
        $details = wp_audio_reader_truncate_text( $details, 1000 );
    }

    $allowed_protocols = array( 'http', 'https' );
    $source            = isset( $payload['source'] ) ? esc_url_raw( $payload['source'], $allowed_protocols ) : '';
    $source_type       = isset( $payload['sourceType'] ) ? sanitize_key( $payload['sourceType'] ) : '';

    $locale = isset( $payload['locale'] ) ? sanitize_text_field( $payload['locale'] ) : '';
    if ( $locale ) {
        $locale = preg_replace( '/[^a-z0-9_\-]/i', '', $locale );
        $locale = wp_audio_reader_truncate_text( $locale, 32 );
    }
    $data = array(
        'event'       => isset( $payload['event'] ) ? sanitize_key( $payload['event'] ) : 'unknown',
        'post_id'     => isset( $payload['postId'] ) ? absint( $payload['postId'] ) : 0,
        'slug'        => isset( $payload['slug'] ) ? sanitize_title( $payload['slug'] ) : '',
        'decision'    => isset( $payload['decision'] ) ? sanitize_key( $payload['decision'] ) : '',
        'source'      => $source ? $source : null,
        'source_type' => $source_type ? $source_type : null,
        'position'    => isset( $payload['position'] ) ? floatval( $payload['position'] ) : null,
        'volume'      => isset( $payload['volume'] ) ? floatval( $payload['volume'] ) : null,
        'muted'       => isset( $payload['muted'] ) ? ( $payload['muted'] ? 'true' : 'false' ) : null,
        'tts'         => ! empty( $payload['tts'] ) ? '1' : '0',
        'locale'      => $locale ? $locale : null,
        'logged_in'   => is_user_logged_in() ? '1' : '0',
        'client_id'   => $client_id ? $client_id : null,
        'user_agent'  => $user_agent ? $user_agent : null,
        'error_code'  => isset( $payload['errorCode'] ) ? sanitize_text_field( $payload['errorCode'] ) : null,
        'details'     => $details ? $details : null,
    );

    if ( is_user_logged_in() ) {
        $user = wp_get_current_user();
        if ( $user && $user->exists() ) {
            $data['user_id']    = $user->ID;
            $data['user_login'] = $user->user_login;
        }
    }

    if ( ! wp_audio_reader_validate_log_payload( $data ) ) {
        wp_audio_reader_log_admin_event(
            'log_payload_rejected',
            array(
                'reason'    => 'suspicious_content',
                'client_id' => $client_id ? $client_id : '(empty)',
            ),
            'warning'
        );

        wp_send_json_error( array( 'message' => 'invalid_payload_content' ), 400 );
    }

    wp_audio_reader_usage_logger()->write( $level, $context, $data );

    wp_send_json_success();
}
add_action( 'wp_ajax_wp_audio_reader_log_event', 'wp_audio_reader_handle_log_event' );
add_action( 'wp_ajax_nopriv_wp_audio_reader_log_event', 'wp_audio_reader_handle_log_event' );

function wp_audio_reader_download_log() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to download the log.', 'wp-audio-reader' ) );
    }

    check_admin_referer( 'wp_audio_reader_download_log' );

    $logger = wp_audio_reader_usage_logger();
    $path   = $logger->get_log_path();
    $exists = file_exists( $path );

    wp_audio_reader_log_admin_event(
        'log_download',
        array(
            'file'   => basename( $path ),
            'bytes'  => $exists ? filesize( $path ) : 0,
            'result' => $exists ? 'success' : 'missing',
        ),
        $exists ? 'info' : 'error'
    );

    if ( ! $exists ) {
        wp_die( esc_html__( 'Log file not found.', 'wp-audio-reader' ) );
    }

    $logger->stream_download();
    exit;
}
add_action( 'admin_post_wp_audio_reader_download_log', 'wp_audio_reader_download_log' );

function wp_audio_reader_clear_log() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to clear the log.', 'wp-audio-reader' ) );
    }

    check_admin_referer( 'wp_audio_reader_clear_log' );

    wp_audio_reader_usage_logger()->clear();
    wp_audio_reader_log_admin_event( 'log_cleared', array( 'result' => 'success' ) );
    wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=wp_audio_reader_logs' ) );
    exit;
}
add_action( 'admin_post_wp_audio_reader_clear_log', 'wp_audio_reader_clear_log' );

function wp_audio_reader_download_log_archive() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to download archives.', 'wp-audio-reader' ) );
    }

    $basename = isset( $_POST['archive'] ) ? sanitize_text_field( wp_unslash( $_POST['archive'] ) ) : '';
    check_admin_referer( 'wp_audio_reader_download_log_archive_' . $basename );

    if ( ! $basename ) {
        wp_die( esc_html__( 'Missing archive identifier.', 'wp-audio-reader' ) );
    }

    $logger  = wp_audio_reader_usage_logger();
    $success = $logger->stream_archive( $basename );

    wp_audio_reader_log_admin_event(
        'archive_download',
        array(
            'archive' => $basename,
            'result'  => $success ? 'success' : 'missing',
        ),
        $success ? 'info' : 'error'
    );

    if ( ! $success ) {
        wp_die( esc_html__( 'Archive file not found.', 'wp-audio-reader' ) );
    }

    exit;
}
add_action( 'admin_post_wp_audio_reader_download_log_archive', 'wp_audio_reader_download_log_archive' );

function wp_audio_reader_delete_log_archive() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to delete archives.', 'wp-audio-reader' ) );
    }

    $basename = isset( $_POST['archive'] ) ? sanitize_text_field( wp_unslash( $_POST['archive'] ) ) : '';
    check_admin_referer( 'wp_audio_reader_delete_log_archive_' . $basename );

    $redirect = wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=wp_audio_reader_logs' );

    if ( ! $basename ) {
        wp_audio_reader_log_admin_event( 'archive_delete', array( 'archive' => '', 'result' => 'missing_identifier' ), 'error' );
        wp_safe_redirect( add_query_arg( 'war_log_error', 'missing_archive', $redirect ) );
        exit;
    }

    $deleted = wp_audio_reader_usage_logger()->delete_archive( $basename );

    wp_audio_reader_log_admin_event(
        'archive_delete',
        array(
            'archive' => $basename,
            'result'  => $deleted ? 'success' : 'failed',
        ),
        $deleted ? 'info' : 'error'
    );

    if ( $deleted ) {
        wp_safe_redirect( add_query_arg( 'war_log_deleted', rawurlencode( $basename ), $redirect ) );
    } else {
        wp_safe_redirect( add_query_arg( 'war_log_error', 'delete_failed', $redirect ) );
    }
    exit;
}
add_action( 'admin_post_wp_audio_reader_delete_log_archive', 'wp_audio_reader_delete_log_archive' );

function wp_audio_reader_download_admin_log() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to download the admin log.', 'wp-audio-reader' ) );
    }

    check_admin_referer( 'wp_audio_reader_download_admin_log' );

    $logger = wp_audio_reader_admin_logger();
    $path   = $logger->get_log_path();
    $exists = file_exists( $path );

    wp_audio_reader_log_admin_event(
        'admin_log_download',
        array(
            'file'   => basename( $path ),
            'bytes'  => $exists ? filesize( $path ) : 0,
            'result' => $exists ? 'success' : 'missing',
        ),
        $exists ? 'info' : 'error'
    );

    if ( ! $exists ) {
        wp_die( esc_html__( 'Admin log file not found.', 'wp-audio-reader' ) );
    }

    $logger->stream_download();
    exit;
}
add_action( 'admin_post_wp_audio_reader_download_admin_log', 'wp_audio_reader_download_admin_log' );

function wp_audio_reader_clear_admin_log() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to clear the admin log.', 'wp-audio-reader' ) );
    }

    check_admin_referer( 'wp_audio_reader_clear_admin_log' );

    wp_audio_reader_admin_logger()->clear();
    wp_audio_reader_log_admin_event( 'admin_log_cleared', array( 'result' => 'success' ) );

    wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=wp_audio_reader_admin_log' ) );
    exit;
}
add_action( 'admin_post_wp_audio_reader_clear_admin_log', 'wp_audio_reader_clear_admin_log' );

function wp_audio_reader_download_admin_log_archive() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to download admin archives.', 'wp-audio-reader' ) );
    }

    $basename = isset( $_POST['archive'] ) ? sanitize_text_field( wp_unslash( $_POST['archive'] ) ) : '';
    check_admin_referer( 'wp_audio_reader_download_admin_log_archive_' . $basename );

    if ( ! $basename ) {
        wp_die( esc_html__( 'Missing archive identifier.', 'wp-audio-reader' ) );
    }

    $logger  = wp_audio_reader_admin_logger();
    $success = $logger->stream_archive( $basename );

    wp_audio_reader_log_admin_event(
        'admin_archive_download',
        array(
            'archive' => $basename,
            'result'  => $success ? 'success' : 'missing',
        ),
        $success ? 'info' : 'error'
    );

    if ( ! $success ) {
        wp_die( esc_html__( 'Admin archive file not found.', 'wp-audio-reader' ) );
    }

    exit;
}
add_action( 'admin_post_wp_audio_reader_download_admin_log_archive', 'wp_audio_reader_download_admin_log_archive' );

function wp_audio_reader_delete_admin_log_archive() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to delete admin archives.', 'wp-audio-reader' ) );
    }

    $basename = isset( $_POST['archive'] ) ? sanitize_text_field( wp_unslash( $_POST['archive'] ) ) : '';
    check_admin_referer( 'wp_audio_reader_delete_admin_log_archive_' . $basename );

    $redirect = wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=wp_audio_reader_admin_log' );

    if ( ! $basename ) {
        wp_audio_reader_log_admin_event( 'admin_archive_delete', array( 'archive' => '', 'result' => 'missing_identifier' ), 'error' );
        wp_safe_redirect( add_query_arg( 'war_admin_log_error', 'missing_archive', $redirect ) );
        exit;
    }

    $deleted = wp_audio_reader_admin_logger()->delete_archive( $basename );

    wp_audio_reader_log_admin_event(
        'admin_archive_delete',
        array(
            'archive' => $basename,
            'result'  => $deleted ? 'success' : 'failed',
        ),
        $deleted ? 'info' : 'error'
    );

    if ( $deleted ) {
        wp_safe_redirect( add_query_arg( 'war_admin_log_deleted', rawurlencode( $basename ), $redirect ) );
    } else {
        wp_safe_redirect( add_query_arg( 'war_admin_log_error', 'delete_failed', $redirect ) );
    }
    exit;
}
add_action( 'admin_post_wp_audio_reader_delete_admin_log_archive', 'wp_audio_reader_delete_admin_log_archive' );

function wp_audio_reader_export_log_csv() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to export the log.', 'wp-audio-reader' ) );
    }

    check_admin_referer( 'wp_audio_reader_export_log_csv' );

    $limit    = isset( $_POST['limit'] ) ? absint( $_POST['limit'] ) : 200;
    $contains = isset( $_POST['contains'] ) ? sanitize_text_field( wp_unslash( $_POST['contains'] ) ) : '';
    $decision = isset( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';

    $levels = array();
    if ( ! empty( $_POST['level'] ) ) {
        foreach ( (array) $_POST['level'] as $lvl ) {
            $lvl = sanitize_key( wp_unslash( $lvl ) );
            if ( $lvl ) {
                $levels[] = $lvl;
            }
        }
    }

    $entries = wp_audio_reader_usage_logger()->get_entries(
        array(
            'limit'    => max( 1, min( $limit, 5000 ) ),
            'levels'   => $levels,
            'contains' => $contains,
            'decision' => $decision,
        )
    );

    wp_audio_reader_log_admin_event(
        'log_export_csv',
        array(
            'count' => count( $entries ),
        )
    );

    wp_audio_reader_output_csv( 'usage', $entries );
}
add_action( 'admin_post_wp_audio_reader_export_log_csv', 'wp_audio_reader_export_log_csv' );

function wp_audio_reader_export_admin_log_csv() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to export the admin log.', 'wp-audio-reader' ) );
    }

    check_admin_referer( 'wp_audio_reader_export_admin_log_csv' );

    $limit    = isset( $_POST['limit'] ) ? absint( $_POST['limit'] ) : 200;
    $contains = isset( $_POST['contains'] ) ? sanitize_text_field( wp_unslash( $_POST['contains'] ) ) : '';

    $levels = array();
    if ( ! empty( $_POST['level'] ) ) {
        foreach ( (array) $_POST['level'] as $lvl ) {
            $lvl = sanitize_key( wp_unslash( $lvl ) );
            if ( $lvl ) {
                $levels[] = $lvl;
            }
        }
    }

    $entries = wp_audio_reader_admin_logger()->get_entries(
        array(
            'limit'    => max( 1, min( $limit, 5000 ) ),
            'levels'   => $levels,
            'contains' => $contains,
        )
    );

    wp_audio_reader_log_admin_event(
        'admin_log_export_csv',
        array(
            'count' => count( $entries ),
        )
    );

    wp_audio_reader_output_csv( 'admin', $entries );
}
add_action( 'admin_post_wp_audio_reader_export_admin_log_csv', 'wp_audio_reader_export_admin_log_csv' );

function wp_audio_reader_output_csv( $type, array $entries ) {
    nocache_headers();
    header( 'Content-Type: text/csv; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename="audio-reader-' . sanitize_key( $type ) . '-log-' . gmdate( 'Ymd-His' ) . '.csv"' );

    $output = fopen( 'php://output', 'w' );
    fputcsv( $output, array( 'timestamp', 'level', 'context', 'message' ) );

    foreach ( $entries as $line ) {
        $line = (string) $line;
        if ( preg_match( '/^(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}) \[(\w+)\] \[([^\]]+)\]\s*(.*)$/', $line, $matches ) ) {
            fputcsv( $output, array( $matches[1], strtolower( $matches[2] ), $matches[3], $matches[4] ) );
        } else {
            fputcsv( $output, array( '', '', '', $line ) );
        }
    }

    fclose( $output );
    exit;
}
