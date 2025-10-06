<?php
/*
Plugin Name: WP Audio Reader by TavIR
Plugin URI: https://www.tavir.hu/wp-audio-reader
Description: Adds MP3 and TTS playback to posts and pages with a floating player, multilingual controls, and resilient admin/user logging with integrity safeguards.
Version: 2.51
Author: TavIR (Robert Cseh)
Author URI: https://www.tavir.hu/
Text Domain: wp-audio-reader
Domain Path: /languages
Requires at least: 6.2
Tested up to: 6.8.3
Requires PHP: 8.2
Stable tag: 2.51
*/

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'WP_AUDIO_READER_VERSION', '2.51' );
define( 'WP_AUDIO_READER_PATH', plugin_dir_path(__FILE__) );
define( 'WP_AUDIO_READER_URL', plugin_dir_url(__FILE__) );

if ( ! isset( $GLOBALS['wp_audio_reader_asset_manifest'] ) || ! is_array( $GLOBALS['wp_audio_reader_asset_manifest'] ) ) {
    $GLOBALS['wp_audio_reader_asset_manifest'] = array();
}

if ( ! isset( $GLOBALS['wp_audio_reader_missing_assets'] ) || ! is_array( $GLOBALS['wp_audio_reader_missing_assets'] ) ) {
    $GLOBALS['wp_audio_reader_missing_assets'] = array();
}

if ( ! isset( $GLOBALS['wp_audio_reader_has_player'] ) ) {
    $GLOBALS['wp_audio_reader_has_player'] = false;
}

function wp_audio_reader_get_registered_asset_manifest() {
    global $wp_audio_reader_asset_manifest;

    if ( ! is_array( $wp_audio_reader_asset_manifest ) ) {
        return array();
    }

    return $wp_audio_reader_asset_manifest;
}

function wp_audio_reader_render_missing_assets_notice() {
    global $wp_audio_reader_missing_assets;

    if ( empty( $wp_audio_reader_missing_assets ) ) {
        return;
    }

    $paths = array_map( 'sanitize_text_field', (array) $wp_audio_reader_missing_assets );
    $paths = array_unique( array_filter( $paths ) );

    if ( empty( $paths ) ) {
        return;
    }

    sort( $paths, SORT_NATURAL | SORT_FLAG_CASE );

    /* translators: %s: comma separated list of missing asset paths. */
    $message = sprintf(
        esc_html__( 'The following WP Audio Reader assets are missing: %s', 'wp-audio-reader' ),
        esc_html( implode( ', ', $paths ) )
    );

    printf( '<div class="notice notice-error"><p>%s</p></div>', $message );
}

function wp_audio_reader_flag_missing_asset( $relative_path ) {
    $relative_path = is_string( $relative_path ) ? trim( $relative_path ) : '';
    if ( '' === $relative_path ) {
        return;
    }

    $relative_path = ltrim( $relative_path, '/' );

    global $wp_audio_reader_missing_assets;
    if ( ! is_array( $wp_audio_reader_missing_assets ) ) {
        $wp_audio_reader_missing_assets = array();
    }

    if ( ! in_array( $relative_path, $wp_audio_reader_missing_assets, true ) ) {
        $wp_audio_reader_missing_assets[] = $relative_path;
    }

    if ( is_admin() && ! has_action( 'admin_notices', 'wp_audio_reader_render_missing_assets_notice' ) ) {
        add_action( 'admin_notices', 'wp_audio_reader_render_missing_assets_notice' );
    }

    if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
        error_log( 'WP Audio Reader missing asset: ' . $relative_path );
    }
}

function wp_audio_reader_get_asset_metadata( $relative_path ) {
    $relative_path = is_string( $relative_path ) ? trim( $relative_path ) : '';
    $relative_path = ltrim( $relative_path, '/' );

    if ( '' === $relative_path ) {
        return array(
            'relative' => '',
            'path'     => '',
            'url'      => '',
            'exists'   => false,
            'version'  => WP_AUDIO_READER_VERSION,
        );
    }

    global $wp_audio_reader_asset_manifest;

    if ( isset( $wp_audio_reader_asset_manifest[ $relative_path ] ) ) {
        return $wp_audio_reader_asset_manifest[ $relative_path ];
    }

    $absolute_path = WP_AUDIO_READER_PATH . $relative_path;
    $url           = WP_AUDIO_READER_URL . $relative_path;
    $exists        = file_exists( $absolute_path );
    $version       = WP_AUDIO_READER_VERSION;

    if ( $exists ) {
        $mtime = filemtime( $absolute_path );
        if ( $mtime ) {
            $version = $mtime;
        }
    } else {
        wp_audio_reader_flag_missing_asset( $relative_path );
    }

    $wp_audio_reader_asset_manifest[ $relative_path ] = array(
        'relative' => $relative_path,
        'path'     => $absolute_path,
        'url'      => $url,
        'exists'   => $exists,
        'version'  => $version,
    );

    return $wp_audio_reader_asset_manifest[ $relative_path ];
}

// Nyelvi fájlok betöltése automatikus felderítéssel
function wp_audio_reader_load_textdomain() {
    unload_textdomain( 'wp-audio-reader' );

    load_plugin_textdomain( 'wp-audio-reader', false, dirname( plugin_basename(__FILE__) ) . '/languages' );
}
add_action( 'plugins_loaded', 'wp_audio_reader_load_textdomain' );

function wp_audio_reader_get_default_tts_rules() {
    return array(
        'sentence_endings' => array( '.', '!', '?', '…', ':', ';' ),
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
            '.oldalsáv',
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
        if ( '' === $pattern ) {
            continue;
        }

        $regex = array(
            'pattern'     => $pattern,
            'replacement' => $replacement,
            'flags'       => 'g',
            'raw'         => $pattern,
        );

        if ( preg_match( '#^/(.*?)/(\w*)$#', $pattern, $matches ) ) {
            $regex['pattern'] = $matches[1];
            $regex['flags']   = $matches[2] !== '' ? $matches[2] : 'g';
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
            'invalid_regex'    => __( '⚠ Invalid regex skipped: %s', 'wp-audio-reader' ),
            'invalid_selector' => __( '⚠ Invalid selector ignored: %s', 'wp-audio-reader' ),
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

// Fájlok
require_once WP_AUDIO_READER_PATH . 'includes/admin-common.php';
require_once WP_AUDIO_READER_PATH . 'includes/admin-log.php';
require_once WP_AUDIO_READER_PATH . 'includes/user-log.php';
require_once WP_AUDIO_READER_PATH . 'admin/general.php';
require_once WP_AUDIO_READER_PATH . 'admin/help.php';
require_once WP_AUDIO_READER_PATH . 'frontend/player.php';
// 1.35: Új TTS admin oldal
require_once WP_AUDIO_READER_PATH . 'admin/tts.php';
require_once WP_AUDIO_READER_PATH . 'admin/details.php';
require_once WP_AUDIO_READER_PATH . 'admin/logs.php';

// Admin menü (központilag)
function wp_audio_reader_add_admin_menu() {
    // Főmenü: a General oldalra mutat
    add_menu_page(
        esc_html__( 'Audio Reader', 'wp-audio-reader' ),
        esc_html__( 'Audio Reader', 'wp-audio-reader' ),
        'manage_options',
        'wp_audio_reader_settings',
        'wp_audio_reader_render_general_page',
        'dashicons-megaphone'
    );

    // General (a top-levelre mutató első almenü)
    add_submenu_page(
        'wp_audio_reader_settings',
        esc_html__( 'General Settings', 'wp-audio-reader' ),
        esc_html__( 'General Settings', 'wp-audio-reader' ),
        'manage_options',
        'wp_audio_reader_settings',
        'wp_audio_reader_render_general_page'
    );

    // 1.35: Új almenü a TTS Settings oldalhoz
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

// Admin assetek
function wp_audio_reader_enqueue_admin_assets( $hook ) {
    if ( false === strpos( $hook, 'wp_audio_reader' ) ) {
        return;
    }

    $admin_css = wp_audio_reader_get_asset_metadata( 'assets/css/admin.css' );
    if ( $admin_css['exists'] ) {
        wp_enqueue_style(
            'wp-audio-reader-admin',
            $admin_css['url'],
            array(),
            $admin_css['version']
        );
    }

    $admin_js = wp_audio_reader_get_asset_metadata( 'admin/general.js' );

    if ( ! wp_script_is( 'wp-audio-reader-general', 'enqueued' ) && $admin_js['exists'] ) {
        wp_enqueue_script(
            'wp-audio-reader-admin',
            $admin_js['url'],
            array( 'jquery', 'wp-i18n' ),
            $admin_js['version'],
            true
        );

        wp_set_script_translations( 'wp-audio-reader-admin', 'wp-audio-reader', WP_AUDIO_READER_PATH . 'languages' );
    }
}
add_action('admin_enqueue_scripts','wp_audio_reader_enqueue_admin_assets');

// Frontend assetek
function wp_audio_reader_enqueue_frontend_assets() {
    $frontend_css = wp_audio_reader_get_asset_metadata( 'assets/css/frontend.css' );
    if ( $frontend_css['exists'] ) {
        wp_enqueue_style(
            'wp-audio-reader-frontend',
            $frontend_css['url'],
            array(),
            $frontend_css['version']
        );
    }

    $frontend_js = wp_audio_reader_get_asset_metadata( 'assets/js/frontend.js' );
    if ( $frontend_js['exists'] ) {
        wp_enqueue_script(
            'wp-audio-reader-frontend',
            $frontend_js['url'],
            array( 'wp-i18n' ),
            $frontend_js['version'],
            true
        );

        wp_localize_script(
            'wp-audio-reader-frontend',
            'wp_audio_reader_tts_rules',
            wp_audio_reader_get_tts_rules_for_frontend()
        );
        if ( function_exists( 'wp_audio_reader_get_user_log_frontend_config' ) ) {
            wp_localize_script(
                'wp-audio-reader-frontend',
                'wp_audio_reader_logging',
                wp_audio_reader_get_user_log_frontend_config()
            );
        }
        wp_set_script_translations( 'wp-audio-reader-frontend', 'wp-audio-reader', WP_AUDIO_READER_PATH . 'languages' );
    }
}
add_action('wp_enqueue_scripts','wp_audio_reader_enqueue_frontend_assets');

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
