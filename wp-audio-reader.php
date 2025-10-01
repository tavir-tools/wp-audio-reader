<?php
/*
Plugin Name: WP Audio Reader by TavIR
Description: Adds MP3 audio playback to posts and pages with floating player and multilingual support.
Version: 2.21
Author: TavIR (Robert Cseh)
Text Domain: wp-audio-reader
Domain Path: /languages
*/

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'WP_AUDIO_READER_VERSION', '2.21' );
define( 'WP_AUDIO_READER_PATH', plugin_dir_path(__FILE__) );
define( 'WP_AUDIO_READER_URL', plugin_dir_url(__FILE__) );

// Nyelvi fájlok betöltése
function wp_audio_reader_load_textdomain() {
    load_plugin_textdomain( 'wp-audio-reader', false, dirname( plugin_basename(__FILE__) ) . '/languages' );
}
add_action( 'plugins_loaded', 'wp_audio_reader_load_textdomain' );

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
        'wp_audio_reader', // top-level slug
        'wp_audio_reader_render_general_page',
        'dashicons-megaphone'
    );

    // General (a top-levelre mutató első almenü)
    add_submenu_page(
        'wp_audio_reader',
        esc_html__( 'General', 'wp-audio-reader' ),
        esc_html__( 'General', 'wp-audio-reader' ),
        'manage_options',
        'wp_audio_reader',
        'wp_audio_reader_render_general_page'
    );

    // 1.35: Új almenü a TTS Settings oldalhoz
    add_submenu_page(
        'wp_audio_reader',
        esc_html__( 'TTS Settings', 'wp-audio-reader' ),
        esc_html__( 'TTS Settings', 'wp-audio-reader' ),
        'manage_options',
        'wp_audio_reader_tts',
        'wp_audio_reader_render_tts_page'
    );


    // Help
    add_submenu_page(
        'wp_audio_reader',
        esc_html__( 'Help', 'wp-audio-reader' ),
        esc_html__( 'Help', 'wp-audio-reader' ),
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
    wp_enqueue_script(
        'wp-audio-reader-frontend',
        WP_AUDIO_READER_URL . 'assets/js/frontend.js',
        array( 'wp-i18n' ),
        WP_AUDIO_READER_VERSION,
        true
    );
    wp_set_script_translations( 'wp-audio-reader-frontend', 'wp-audio-reader', WP_AUDIO_READER_PATH . 'languages' );
}
add_action('wp_enqueue_scripts','wp_audio_reader_enqueue_frontend_assets');
