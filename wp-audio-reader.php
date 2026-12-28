<?php
/*
Plugin Name: WP Audio Reader by TavIR
Plugin URI: https://www.tavir.hu/wp-audio-reader
Description: Adds MP3 and TTS playback to posts and pages with floating player, multilingual controls, and activity logging.
Version: 4.2
Author: TavIR (Robert Cseh)
Author URI: https://www.tavir.hu/
Text Domain: wp-audio-reader
Domain Path: /languages
Requires at least: 6.0
Tested up to: 6.8.2
Requires PHP: 8.1
Stable tag: 4.2
Source: https://www.tavir.hu/wp-audio-reader
Date: 2026-07-03
*/

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'WP_AUDIO_READER_VERSION', '4.2' );
define( 'WP_AUDIO_READER_PATH', plugin_dir_path(__FILE__) );
define( 'WP_AUDIO_READER_URL', plugin_dir_url(__FILE__) );

// Load language files with automatic discovery
function wp_audio_reader_load_textdomain() {
    $locale = determine_locale();
    $locale = apply_filters( 'plugin_locale', $locale, 'wp-audio-reader' );

    unload_textdomain( 'wp-audio-reader' );

    $mofile = WP_AUDIO_READER_PATH . 'languages/wp-audio-reader-' . $locale . '.mo';
    if ( file_exists( $mofile ) ) {
        load_textdomain( 'wp-audio-reader', $mofile );
    }

    load_plugin_textdomain( 'wp-audio-reader', false, dirname( plugin_basename(__FILE__) ) . '/languages' );
}
add_action( 'plugins_loaded', 'wp_audio_reader_load_textdomain' );

function wp_audio_reader_get_default_tts_rules() {
    return array(
        'sentence_endings' => array( '.', '!', '?', '...', ':', ';' ),
        'abbreviation_replacements' => array(
            'etc.' => __( 'et cetera', 'wp-audio-reader' ),
            'pl.'  => __( 'for example', 'wp-audio-reader' ),
            'kb.'  => __( 'approximately', 'wp-audio-reader' ),
            'stb.' => __( 'and so on', 'wp-audio-reader' ),
            'Dr.'  => __( 'Doctor', 'wp-audio-reader' ),
            'Mr.'  => __( 'Mister', 'wp-audio-reader' ),
        ),
        'exclude_selectors' => array(
            '.ez-toc-container',
            '.wp-audio-reader',
            'nav',
            'footer',
            '.sidebar',
            '.related-posts',
            '#comments',
            '.oldalsav',
            '.kapcsolodo-cikkek',
            '#hozzaszolasok',
        ),
        'regex_filters' => array(
            array(
                'pattern'     => '\\d+V',
                'replacement' => __( 'volt', 'wp-audio-reader' ),
                'flags'       => 'g',
                'raw'         => '/\\d+V/',
            ),
            array(
                'pattern'     => '\\d+mg',
                'replacement' => __( 'milligram', 'wp-audio-reader' ),
                'flags'       => 'g',
                'raw'         => '/\\d+mg/',
            ),
            array(
                'pattern'     => 'km\\/h',
                'replacement' => __( 'kilometers per hour', 'wp-audio-reader' ),
                'flags'       => 'g',
                'raw'         => '/km\\/h/',
            ),
            array(
                'pattern'     => 'Dr\\.',
                'replacement' => __( 'Doctor', 'wp-audio-reader' ),
                'flags'       => 'g',
                'raw'         => '/Dr\\./',
            ),
            array(
                'pattern'     => 'Mr\\.',
                'replacement' => __( 'Mister', 'wp-audio-reader' ),
                'flags'       => 'g',
                'raw'         => '/Mr\\./',
            ),
        ),
        'skip_forward_sentences'  => 1,
        'skip_backward_sentences' => 1,
        'speed_steps'             => array( 0.75, 1.0, 1.25, 1.5, 2.0 ),
    );
}

function wp_audio_reader_get_default_regex_example_lines() {
    $defaults = wp_audio_reader_get_default_tts_rules();
    $lines    = array();

    if ( empty( $defaults['regex_filters'] ) || ! is_array( $defaults['regex_filters'] ) ) {
        return $lines;
    }

    foreach ( $defaults['regex_filters'] as $rule ) {
        if ( ! is_array( $rule ) ) {
            continue;
        }

        $raw = isset( $rule['raw'] ) ? trim( (string) $rule['raw'] ) : '';
        if ( '' === $raw ) {
            $pattern = isset( $rule['pattern'] ) ? (string) $rule['pattern'] : '';
            $flags   = isset( $rule['flags'] ) ? trim( (string) $rule['flags'] ) : '';
            if ( '' !== $pattern ) {
                $raw = '/' . $pattern . '/';
                if ( '' !== $flags ) {
                    $raw .= $flags;
                }
            }
        }

        if ( '' === $raw ) {
            continue;
        }

        $replacement = isset( $rule['replacement'] ) ? (string) $rule['replacement'] : '';
        $lines[]     = $raw . ' => ' . $replacement;
    }

    return $lines;
}

function wp_audio_reader_format_decimal( $value, $precision = 1 ) {
    $precision = max( 0, (int) $precision );
    $float     = (float) $value;
    $rounded   = round( $float, $precision );

    if ( 0 === $precision ) {
        return number_format( $rounded, 0, '.', '' );
    }

    $formatted = number_format( $rounded, $precision, '.', '' );
    return rtrim( rtrim( $formatted, '0' ), '.' );
}

function wp_audio_reader_normalize_sentence_endings( $raw, $defaults ) {
    $value = is_string( $raw ) ? trim( $raw ) : '';
    if ( '' === $value ) {
        return array_values( $defaults );
    }

    $parts = preg_split( '/[\s,]+/', $value );
    $parts = array_filter( array_map( 'trim', $parts ) );
    if ( empty( $parts ) ) {
        return array_values( $defaults );
    }

    return array_values( array_unique( $parts ) );
}

function wp_audio_reader_parse_abbreviation_rules( $raw, $defaults ) {
    $value = is_string( $raw ) ? trim( $raw ) : '';
    if ( '' === $value ) {
        return $defaults;
    }

    $lines = preg_split( '/\r?\n/', $value );
    $parsed = array();

    foreach ( $lines as $line ) {
        $line = trim( $line );
        if ( '' === $line ) {
            continue;
        }
        if ( false === strpos( $line, '=>' ) ) {
            continue;
        }
        list( $from, $to ) = array_map( 'trim', explode( '=>', $line, 2 ) );
        if ( '' === $from ) {
            continue;
        }
        $parsed[ $from ] = $to;
    }

    if ( empty( $parsed ) ) {
        return $defaults;
    }

    return $parsed;
}

function wp_audio_reader_parse_exclude_selectors( $raw, $defaults ) {
    $value = is_string( $raw ) ? trim( $raw ) : '';
    if ( '' === $value ) {
        return array_values( $defaults );
    }

    $selectors = preg_split( '/\s*,\s*|\r?\n/', $value );
    $selectors = array_filter( array_map( 'trim', $selectors ) );
    if ( empty( $selectors ) ) {
        return array_values( $defaults );
    }

    return array_values( array_unique( $selectors ) );
}

function wp_audio_reader_parse_regex_rules( $raw, $defaults ) {
    $value = is_string( $raw ) ? trim( $raw ) : '';
    if ( '' === $value ) {
        return $defaults;
    }

    $lines = preg_split( '/\r?\n/', $value );
    $parsed = array();

    foreach ( $lines as $line ) {
        $line = trim( $line );
        if ( '' === $line ) {
            continue;
        }
        if ( false === strpos( $line, '=>' ) ) {
            continue;
        }
        list( $pattern, $replacement ) = array_map( 'trim', explode( '=>', $line, 2 ) );
        $pattern = rtrim( $pattern, " ;\t\n\r\0\x0B" );
        if ( '' === $pattern ) {
            continue;
        }

        $regex = array(
            'pattern'     => $pattern,
            'replacement' => $replacement,
            'flags'       => 'g',
            'raw'         => $pattern,
        );

        if ( preg_match( '#^/(.*?)/([a-zA-Z]*)$#', $pattern, $matches ) ) {
            $flags = strtolower( $matches[2] );
            $flags = preg_replace( '/[^dgimsuvy]/', '', $flags );
            $regex['pattern'] = $matches[1];
            $regex['flags']   = '' !== $flags ? $flags : 'g';
        }

        $parsed[] = $regex;
    }

    return $parsed;
}

function wp_audio_reader_get_default_speed_steps() {
    return array( 0.75, 1.0, 1.25, 1.5, 2.0 );
}

function wp_audio_reader_parse_speed_steps( $raw, $defaults = null ) {
    if ( null === $defaults ) {
        $defaults = wp_audio_reader_get_default_speed_steps();
    }

    if ( is_array( $raw ) ) {
        $raw = implode( ',', $raw );
    }

    $value = is_string( $raw ) ? trim( $raw ) : '';
    if ( '' === $value ) {
        return array_values( $defaults );
    }

    $parts  = preg_split( '/\s*,\s*/', $value );
    $speeds = array();

    foreach ( $parts as $part ) {
        $part = trim( $part );
        if ( '' === $part ) {
            continue;
        }

        $normalized = floatval( str_replace( ',', '.', $part ) );
        if ( ! is_finite( $normalized ) ) {
            continue;
        }

        $normalized = max( 0.5, min( 3.0, $normalized ) );
        $normalized = round( $normalized, 1 );
        $speeds[]   = $normalized;
    }

    $speeds = array_values( array_unique( $speeds ) );
    sort( $speeds, SORT_NUMERIC );

    if ( empty( $speeds ) ) {
        return array_values( $defaults );
    }

    return $speeds;
}

function wp_audio_reader_format_speed_steps_text( $speeds ) {
    if ( ! is_array( $speeds ) || empty( $speeds ) ) {
        $speeds = wp_audio_reader_get_default_speed_steps();
    }

    $formatted = array_map(
        function( $speed ) {
            return wp_audio_reader_format_decimal( $speed, 1 );
        },
        $speeds
    );

    return implode( ', ', $formatted );
}

function wp_audio_reader_normalize_skip_count( $value, $default = 1 ) {
    $raw = is_numeric( $value ) ? $value : null;
    if ( null === $raw ) {
        $raw = is_string( $value ) ? floatval( $value ) : null;
    }

    if ( null === $raw || ! is_finite( $raw ) ) {
        return max( 1, (int) $default );
    }

    $normalized = (int) round( $raw );
    if ( $normalized < 1 ) {
        $normalized = 1;
    }

    if ( $normalized > 999 ) {
        $normalized = 999;
    }

    return $normalized;
}

function wp_audio_reader_prepare_localized_data( $value ) {
    if ( is_array( $value ) ) {
        $prepared = array();
        foreach ( $value as $key => $item ) {
            $prepared[ $key ] = wp_audio_reader_prepare_localized_data( $item );
        }
        return $prepared;
    }

    if ( is_string( $value ) ) {
        return wp_check_invalid_utf8( $value, true );
    }

    return $value;
}

function wp_audio_reader_get_tts_rules_for_frontend() {
    $defaults = wp_audio_reader_get_default_tts_rules();
    $options  = get_option( 'wp_audio_reader_tts', array() );
    $general  = get_option( 'wp_audio_reader_general', array() );

    $title_length = isset( $general['floating_title_length'] ) ? intval( $general['floating_title_length'] ) : 40;
    if ( $title_length < 20 ) {
        $title_length = 20;
    } elseif ( $title_length > 120 ) {
        $title_length = 120;
    }

    $floating_behavior = $general['floating_title_behavior'] ?? 'truncate';
    $allowed_behaviors = array( 'truncate', 'scroll_left', 'scroll_right', 'none' );
    if ( ! in_array( $floating_behavior, $allowed_behaviors, true ) ) {
        $floating_behavior = 'truncate';
    }

    $sentence_endings = wp_audio_reader_normalize_sentence_endings(
        $options['sentence_endings'] ?? '',
        $defaults['sentence_endings']
    );

    $abbreviations = wp_audio_reader_parse_abbreviation_rules(
        $options['abbreviation_replacements'] ?? '',
        $defaults['abbreviation_replacements']
    );

    $exclude_selectors = wp_audio_reader_parse_exclude_selectors(
        $options['exclude_selectors'] ?? '',
        $defaults['exclude_selectors']
    );

    $raw_regex_rules = $options['regex_filters'] ?? ( $options['filters'] ?? '' );
    $regex_rules = wp_audio_reader_parse_regex_rules(
        $raw_regex_rules,
        $defaults['regex_filters']
    );

    $tts_rate  = isset( $options['tts_rate'] ) ? floatval( $options['tts_rate'] ) : ( $general['tts_rate'] ?? 1.0 );
    $tts_pitch = isset( $options['tts_pitch'] ) ? floatval( $options['tts_pitch'] ) : ( $general['tts_pitch'] ?? 1.0 );

    if ( isset( $general['tts_volume'] ) ) {
        $tts_volume = max( 0.0, min( 1.0, floatval( $general['tts_volume'] ) ) );
    } elseif ( isset( $general['default_volume'] ) ) {
        $tts_volume = max( 0, min( 100, intval( $general['default_volume'] ) ) ) / 100;
    } else {
        $tts_volume = 1.0;
    }

    $mp3_volume_percent = isset( $general['default_volume'] ) ? max( 0, min( 100, intval( $general['default_volume'] ) ) ) : 90;
    $mp3_volume = $mp3_volume_percent / 100;

    $mp3_skip      = isset( $general['mp3_skip'] ) ? max( 1, min( 120, intval( $general['mp3_skip'] ) ) ) : 10;
    $tts_forward   = wp_audio_reader_normalize_skip_count( $options['tts_skip_forward_sentences'] ?? null, 1 );
    $tts_backward  = wp_audio_reader_normalize_skip_count( $options['tts_skip_backward_sentences'] ?? null, 1 );
    $speed_steps   = wp_audio_reader_parse_speed_steps( $options['speed_steps'] ?? '', $defaults['speed_steps'] ?? null );

    return array(
        'version'           => WP_AUDIO_READER_VERSION,
        'sentence_endings' => $sentence_endings,
        'abbreviations'    => array_map(
            function( $from, $to ) {
                return array(
                    'search'      => $from,
                    'replacement' => $to,
                );
            },
            array_keys( $abbreviations ),
            $abbreviations
        ),
        'exclude_selectors' => $exclude_selectors,
        'regex_rules'       => array_map(
            function( $rule ) {
                return array(
                    'pattern'     => $rule['pattern'],
                    'flags'       => $rule['flags'],
                    'replacement' => $rule['replacement'],
                    'raw'         => $rule['raw'] ?? $rule['pattern'],
                );
            },
            $regex_rules
        ),
        'messages' => array(
            'invalid_regex'    => __( 'Warning: Invalid regex skipped: %s', 'wp-audio-reader' ),
            'invalid_selector' => __( 'Warning: Invalid selector ignored: %s', 'wp-audio-reader' ),
            'warnings_title'   => __( 'Warnings:', 'wp-audio-reader' ),
        ),
        'defaults' => array(
            'tts_rate'   => $tts_rate,
            'tts_pitch'  => $tts_pitch,
            'tts_volume' => $tts_volume,
            'mp3_volume' => $mp3_volume,
            'mp3_skip'   => $mp3_skip,
            'tts_skip_forward'   => $tts_forward,
            'tts_skip_backward'  => $tts_backward,
            'speed_steps'        => $speed_steps,
        ),
        'title_length'            => $title_length,
        'floating_title_behavior' => $floating_behavior,
    );
}

// File inclusions
require_once WP_AUDIO_READER_PATH . 'includes/admin-common.php';
require_once WP_AUDIO_READER_PATH . 'includes/admin-log.php';
require_once WP_AUDIO_READER_PATH . 'includes/user-log.php';
require_once WP_AUDIO_READER_PATH . 'admin/general.php';
require_once WP_AUDIO_READER_PATH . 'admin/help.php';
require_once WP_AUDIO_READER_PATH . 'frontend/player.php';
// 1.35: Added dedicated TTS admin page
require_once WP_AUDIO_READER_PATH . 'admin/tts.php';
require_once WP_AUDIO_READER_PATH . 'admin/details.php';
require_once WP_AUDIO_READER_PATH . 'admin/logs.php';

// Admin menu (central registration)
function wp_audio_reader_add_admin_menu() {
    // Main menu: points to the General page
    add_menu_page(
        esc_html__( 'Audio Reader', 'wp-audio-reader' ),
        esc_html__( 'Audio Reader', 'wp-audio-reader' ),
        'manage_options',
        'wp_audio_reader_settings',
        'wp_audio_reader_render_general_page',
        'dashicons-megaphone'
    );

    // General (first submenu pointing to the top-level screen)
    add_submenu_page(
        'wp_audio_reader_settings',
        esc_html__( 'General Settings', 'wp-audio-reader' ),
        esc_html__( 'General Settings', 'wp-audio-reader' ),
        'manage_options',
        'wp_audio_reader_settings',
        'wp_audio_reader_render_general_page'
    );

    // 1.35: Added submenu for the TTS Settings screen
    add_submenu_page(
        'wp_audio_reader_settings',
        esc_html__( 'TTS Settings', 'wp-audio-reader' ),
        esc_html__( 'TTS Settings', 'wp-audio-reader' ),
        'manage_options',
        'wp_audio_reader_tts',
        'wp_audio_reader_render_tts_page'
    );


    // Admin Logs
    add_submenu_page(
        'wp_audio_reader_settings',
        esc_html__( 'Admin Logs', 'wp-audio-reader' ),
        esc_html__( 'Admin Logs', 'wp-audio-reader' ),
        'manage_options',
        'wp_audio_reader_logs',
        'wp_audio_reader_render_logs_page'
    );

    // Help
    add_submenu_page(
        'wp_audio_reader_settings',
        esc_html__( 'Help', 'wp-audio-reader' ),
        esc_html__( 'Help', 'wp-audio-reader' ),
        'manage_options',
        'wp_audio_reader_help',
        'wp_audio_reader_render_help_page'
    );
}
add_action( 'admin_menu', 'wp_audio_reader_add_admin_menu' );

function wp_audio_reader_plugins_api( $result, $action, $args ) {
    if ( 'plugin_information' !== $action ) {
        return $result;
    }

    if ( empty( $args->slug ) || 'wp-audio-reader' !== $args->slug ) {
        return $result;
    }

    $sections = wp_audio_reader_get_plugin_details_sections();

    $result = (object) array(
        'name'        => __( 'WP Audio Reader by TavIR', 'wp-audio-reader' ),
        'slug'        => 'wp-audio-reader',
        'version'     => WP_AUDIO_READER_VERSION,
        'author'      => '<a href="https://www.tavir.hu/">' . esc_html__( 'TavIR (Robert Cseh)', 'wp-audio-reader' ) . '</a>',
        'homepage'    => 'https://www.tavir.hu/wp-audio-reader',
        'sections'    => $sections,
        'download_link' => 'https://www.tavir.hu/wp-audio-reader',
    );

    return $result;
}
add_filter( 'plugins_api', 'wp_audio_reader_plugins_api', 10, 3 );

add_action( 'admin_init', function() {
    if ( isset( $_GET['page'] ) && $_GET['page'] === 'wp_audio_reader' ) {
        wp_safe_redirect( admin_url( 'admin.php?page=wp_audio_reader_settings' ) );
        exit;
    }
} );

// Admin assets.
function wp_audio_reader_enqueue_admin_assets( $hook ) {
    if ( false === strpos( $hook, 'wp_audio_reader' ) ) {
        return;
    }

    wp_enqueue_style( 'wp-audio-reader-admin', WP_AUDIO_READER_URL . 'assets/css/admin.css', array(), WP_AUDIO_READER_VERSION );

    $admin_script = WP_AUDIO_READER_PATH . 'assets/js/admin.js';
    if ( file_exists( $admin_script ) ) {
        wp_enqueue_script( 'wp-audio-reader-admin', WP_AUDIO_READER_URL . 'assets/js/admin.js', array( 'jquery', 'wp-i18n' ), WP_AUDIO_READER_VERSION, true );
        wp_set_script_translations( 'wp-audio-reader-admin', 'wp-audio-reader', WP_AUDIO_READER_PATH . 'languages' );
    }
}
add_action( 'admin_enqueue_scripts', 'wp_audio_reader_enqueue_admin_assets' );

// Frontend assets and automatic insertion.
function wp_audio_reader_get_general_options() {
    $defaults = array(
        'auto_insert_mode'      => 'shortcode_only',
        'insert_position'       => 'shortcode_only',
        'auto_post_types'       => array( 'post', 'page' ),
        'chapters_enabled'      => 0,
        'enable_remote_probing' => 0,
        'audio_schema_enabled'  => 1,
        'media_session_enabled' => 1,
        'keyboard_shortcuts_enabled' => 1,
    );

    $stored = get_option( 'wp_audio_reader_general', array() );
    return is_array( $stored ) ? wp_parse_args( $stored, $defaults ) : $defaults;
}

function wp_audio_reader_content_has_shortcode( $content = null ) {
    if ( null === $content ) {
        if ( is_admin() || ! is_singular() ) {
            return false;
        }
        $post = get_post();
        $content = ( $post && ! empty( $post->post_content ) ) ? $post->post_content : '';
    }

    return is_string( $content ) && has_shortcode( $content, 'audio_reader' );
}

function wp_audio_reader_auto_insert_enabled_for_post( $post = null ) {
    if ( is_admin() || is_feed() || ! is_singular() ) {
        return false;
    }

    $post = $post ? get_post( $post ) : get_post();
    if ( ! $post ) {
        return false;
    }

    $general = wp_audio_reader_get_general_options();
    $mode = $general['auto_insert_mode'] ?? 'shortcode_only';
    if ( 'shortcode_only' === $mode ) {
        return false;
    }

    if ( 'all' === $mode ) {
        return true;
    }

    $types = isset( $general['auto_post_types'] ) && is_array( $general['auto_post_types'] ) ? $general['auto_post_types'] : array( 'post', 'page' );
    return in_array( $post->post_type, array_map( 'sanitize_key', $types ), true );
}

function wp_audio_reader_should_preload_frontend_assets() {
    if ( is_admin() || ! is_singular() ) {
        return false;
    }

    if ( wp_audio_reader_content_has_shortcode() ) {
        return true;
    }

    return wp_audio_reader_auto_insert_enabled_for_post();
}

function wp_audio_reader_enqueue_frontend_assets_now() {
    wp_enqueue_style( 'wp-audio-reader-frontend', WP_AUDIO_READER_URL . 'assets/css/frontend.css', array(), WP_AUDIO_READER_VERSION );
    wp_enqueue_script(
        'wp-audio-reader-frontend',
        WP_AUDIO_READER_URL . 'assets/js/frontend.js',
        array( 'wp-i18n' ),
        WP_AUDIO_READER_VERSION,
        true
    );
    wp_localize_script(
        'wp-audio-reader-frontend',
        'wp_audio_reader_tts_rules',
        wp_audio_reader_prepare_localized_data( wp_audio_reader_get_tts_rules_for_frontend() )
    );
    if ( function_exists( 'wp_audio_reader_get_user_log_frontend_config' ) ) {
        wp_localize_script(
            'wp-audio-reader-frontend',
            'wp_audio_reader_logging',
            wp_audio_reader_prepare_localized_data( wp_audio_reader_get_user_log_frontend_config() )
        );
    }
    wp_set_script_translations( 'wp-audio-reader-frontend', 'wp-audio-reader', WP_AUDIO_READER_PATH . 'languages' );
}

function wp_audio_reader_enqueue_frontend_assets() {
    if ( ! wp_audio_reader_should_preload_frontend_assets() ) {
        return;
    }

    wp_audio_reader_enqueue_frontend_assets_now();
}
add_action( 'wp_enqueue_scripts', 'wp_audio_reader_enqueue_frontend_assets' );

function wp_audio_reader_build_auto_shortcode( $general = null ) {
    if ( null === $general ) {
        $general = wp_audio_reader_get_general_options();
    }

    $chapters  = ! empty( $general['chapters_enabled'] ) ? '1' : '0';

    return sprintf(
        '[audio_reader chapters="%1$s"]',
        esc_attr( $chapters )
    );
}

function wp_audio_reader_auto_insert_player( $content ) {
    if ( ! is_string( $content ) || '' === $content || ! in_the_loop() || ! is_main_query() ) {
        return $content;
    }

    if ( wp_audio_reader_content_has_shortcode( $content ) || wp_audio_reader_content_has_shortcode() || ! wp_audio_reader_auto_insert_enabled_for_post() ) {
        return $content;
    }

    $general = wp_audio_reader_get_general_options();
    $position = $general['insert_position'] ?? 'shortcode_only';
    if ( 'shortcode_only' === $position ) {
        return $content;
    }

    $player = do_shortcode( wp_audio_reader_build_auto_shortcode( $general ) );
    if ( '' === trim( $player ) ) {
        return $content;
    }

    if ( 'after_content' === $position ) {
        return $content . $player;
    }

    return $player . $content;
}
add_filter( 'the_content', 'wp_audio_reader_auto_insert_player', 9 );

function wp_audio_reader_print_late_frontend_assets() {
    if ( empty( $GLOBALS['wp_audio_reader_shortcode_rendered'] ) ) {
        return;
    }

    wp_audio_reader_enqueue_frontend_assets_now();

    if ( ! wp_style_is( 'wp-audio-reader-frontend', 'done' ) ) {
        wp_print_styles( 'wp-audio-reader-frontend' );
    }

    if ( ! wp_script_is( 'wp-audio-reader-frontend', 'done' ) ) {
        wp_print_scripts( 'wp-audio-reader-frontend' );
    }
}
add_action( 'wp_footer', 'wp_audio_reader_print_late_frontend_assets', 1 );

function wp_audio_reader_plugin_action_links( $links ) {
    $settings_url = admin_url( 'admin.php?page=wp_audio_reader_settings' );
    $settings_link = '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'wp-audio-reader' ) . '</a>';
    array_unshift( $links, $settings_link );
    return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'wp_audio_reader_plugin_action_links' );

function wp_audio_reader_plugin_row_meta( $links, $file ) {
    if ( plugin_basename( __FILE__ ) !== $file ) {
        return $links;
    }

    $general_settings_url = admin_url( 'admin.php?page=wp_audio_reader_settings' );
    $links[] = '<a href="' . esc_url( $general_settings_url ) . '">' . esc_html__( 'General Settings', 'wp-audio-reader' ) . '</a>';

    $details_url = admin_url( 'plugin-install.php?tab=plugin-information&plugin=wp-audio-reader&TB_iframe=true&width=600&height=550' );
    $links[] = sprintf(
        '<a href="%1$s" class="thickbox open-plugin-details-modal">%2$s</a>',
        esc_url( $details_url ),
        esc_html__( 'View details', 'wp-audio-reader' )
    );

    return $links;
}
add_filter( 'plugin_row_meta', 'wp_audio_reader_plugin_row_meta', 10, 2 );

function wp_audio_reader_track_plugin_upgrade() {
    $stored = get_option( 'wp_audio_reader_version' );
    if ( WP_AUDIO_READER_VERSION === $stored ) {
        return;
    }

    $old_version = $stored ? $stored : '0';
    update_option( 'wp_audio_reader_version', WP_AUDIO_READER_VERSION );

    if ( function_exists( 'wp_audio_reader_write_admin_log' ) ) {
        $action = 'UPGRADE';
        if ( $stored && version_compare( WP_AUDIO_READER_VERSION, $stored, '<' ) ) {
            $action = 'DOWNGRADE';
        } elseif ( ! $stored || '0' === $stored ) {
            $action = 'INSTALL';
        }
        wp_audio_reader_write_admin_log(
            $action,
            __( 'Plugin Version', 'wp-audio-reader' ),
            'version',
            $old_version,
            WP_AUDIO_READER_VERSION,
            'success',
            null,
            true
        );
    }
}
add_action( 'admin_init', 'wp_audio_reader_track_plugin_upgrade' );











