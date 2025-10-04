<?php
/*
Plugin Name: WP Audio Reader by TavIR
Description: Adds MP3 audio playback to posts and pages with floating player and multilingual support.
Version: 2.35
Author: TavIR (Robert Cseh)
Text Domain: wp-audio-reader
Domain Path: /languages
*/

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'WP_AUDIO_READER_VERSION', '2.35' );
define( 'WP_AUDIO_READER_PATH', plugin_dir_path(__FILE__) );
define( 'WP_AUDIO_READER_URL', plugin_dir_url(__FILE__) );

// Nyelvi fájlok betöltése
function wp_audio_reader_load_textdomain() {
    load_plugin_textdomain( 'wp-audio-reader', false, dirname( plugin_basename(__FILE__) ) . '/languages' );
}
add_action( 'plugins_loaded', 'wp_audio_reader_load_textdomain' );

function wp_audio_reader_get_default_tts_rules() {
    return array(
        'sentence_endings' => array( '.', '!', '?', '…', ':', ';' ),
        'abbreviation_replacements' => array(
            'etc.' => __( 'et cetera', 'wp-audio-reader' ),
            'pl.'  => __( 'például', 'wp-audio-reader' ),
            'kb.'  => __( 'körülbelül', 'wp-audio-reader' ),
            'stb.' => __( 'és a többi', 'wp-audio-reader' ),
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
    );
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

function wp_audio_reader_get_tts_rules_for_frontend() {
    $defaults = wp_audio_reader_get_default_tts_rules();
    $options  = get_option( 'wp_audio_reader_tts', array() );
    $general  = get_option( 'wp_audio_reader_general', array() );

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

    $mp3_skip = isset( $general['mp3_skip'] ) ? max( 1, min( 120, intval( $general['mp3_skip'] ) ) ) : 10;
    $tts_skip = round( max( 0.5, $mp3_skip / 2 ), 1 );

    return array(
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
            'tts_skip'   => $tts_skip,
        ),
    );
}

// Fájlok
require_once WP_AUDIO_READER_PATH . 'admin/general.php';
require_once WP_AUDIO_READER_PATH . 'admin/help.php';
require_once WP_AUDIO_READER_PATH . 'frontend/player.php';
// 1.35: Új TTS admin oldal
require_once WP_AUDIO_READER_PATH . 'admin/tts.php';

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

add_action( 'admin_init', function() {
    if ( isset( $_GET['page'] ) && $_GET['page'] === 'wp_audio_reader' ) {
        wp_safe_redirect( admin_url( 'admin.php?page=wp_audio_reader_settings' ) );
        exit;
    }
} );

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
        wp_audio_reader_get_tts_rules_for_frontend()
    );
    wp_set_script_translations( 'wp-audio-reader-frontend', 'wp-audio-reader', WP_AUDIO_READER_PATH . 'languages' );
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

    return $links;
}
add_filter( 'plugin_row_meta', 'wp_audio_reader_plugin_row_meta', 10, 2 );
