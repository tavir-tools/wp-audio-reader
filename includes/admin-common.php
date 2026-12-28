<?php
/**
 * WP Audio Reader - Admin Common Helpers
 *
 * Version: 4.2
 * Source: https://www.tavir.hu/wp-audio-reader
 * Author: TavIR (Robert Cseh)
 * Date: 2026-07-03
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'wp_audio_reader_admin_header' ) ) {
    /**
     * Renders the unified admin header and navigation menu.
     *
     * @param string $active Current admin page slug (general|tts|logs|help).
     */
    function wp_audio_reader_admin_header( $active = '' ) {
        $pages = array(
            'general' => array(
                'label' => __( 'General Settings', 'wp-audio-reader' ),
                'url'   => admin_url( 'admin.php?page=wp_audio_reader_settings' ),
            ),
            'tts' => array(
                'label' => __( 'TTS Settings', 'wp-audio-reader' ),
                'url'   => admin_url( 'admin.php?page=wp_audio_reader_tts' ),
            ),
            'logs' => array(
                'label' => __( 'Logs', 'wp-audio-reader' ),
                'url'   => admin_url( 'admin.php?page=wp_audio_reader_logs' ),
            ),
            'help' => array(
                'label' => __( 'Help', 'wp-audio-reader' ),
                'url'   => admin_url( 'admin.php?page=wp_audio_reader_help' ),
            ),
        );

        $heading = sprintf(
            /* translators: %s: plugin version number. */
            __( 'WP Audio Reader by TavIR - v%1$s', 'wp-audio-reader' ),
            esc_html( WP_AUDIO_READER_VERSION )
        );

        echo '<div class="wp-audio-reader-admin-header">';
        printf( '<h1 class="wp-heading-inline">%s</h1>', esc_html( $heading ) );
        echo '<h2 class="nav-tab-wrapper wp-clearfix" aria-label="' . esc_attr__( 'WP Audio Reader navigation', 'wp-audio-reader' ) . '">';

        foreach ( $pages as $slug => $page ) {
            $label   = esc_html( $page['label'] );
            $url     = esc_url( $page['url'] );
            $classes = array( 'nav-tab' );
            if ( $slug === $active ) {
                $classes[] = 'nav-tab-active';
            }

            printf(
                '<a href="%1$s" class="%2$s">%3$s</a>',
                $url,
                esc_attr( implode( ' ', $classes ) ),
                $label
            );
        }

        echo '</h2>';
        echo '<hr class="wp-header-end">';
        echo '</div>';
    }
}

if ( ! function_exists( 'wp_audio_reader_flush_detected_caches' ) ) {
    /**
     * Flushes known WordPress caching plugins after settings change.
     *
     * @return array{
     *     flushed: bool,
     *     actions: string[],
     * } Summary of attempted cache routines.
     */
    function wp_audio_reader_flush_detected_caches() {
        $flushed = false;
        $actions = array();

        if ( function_exists( 'wp_cache_flush' ) ) {
            wp_cache_flush();
            $flushed   = true;
            $actions[] = 'wp_cache_flush';
        }

        if ( function_exists( 'wp_cache_clear_cache' ) ) { // WP Super Cache.
            wp_cache_clear_cache();
            $flushed   = true;
            $actions[] = 'wp_cache_clear_cache';
        }

        if ( function_exists( 'rocket_clean_domain' ) ) { // WP Rocket.
            rocket_clean_domain();
            $flushed   = true;
            $actions[] = 'rocket_clean_domain';
        }

        if ( function_exists( 'w3tc_flush_all' ) ) { // W3 Total Cache.
            w3tc_flush_all();
            $flushed   = true;
            $actions[] = 'w3tc_flush_all';
        }

        if ( class_exists( '\\LiteSpeed_Cache_API' ) && method_exists( '\\LiteSpeed_Cache_API', 'purge_all' ) ) {
            \LiteSpeed_Cache_API::purge_all();
            $flushed   = true;
            $actions[] = 'litespeed_cache_purge_all';
        }

        if ( class_exists( '\\SiteGround_Optimizer\\Supercacher\\Supercacher' ) && method_exists( '\\SiteGround_Optimizer\\Supercacher\\Supercacher', 'purge_cache' ) ) {
            \SiteGround_Optimizer\Supercacher\Supercacher::purge_cache();
            $flushed   = true;
            $actions[] = 'siteground_optimizer_purge_cache';
        }

        /**
         * Fires after WP Audio Reader triggers cache flush routines.
         *
         * @param bool  $flushed Whether a cache flush was attempted.
         * @param array $actions List of cache integration identifiers that were called.
         */
        do_action( 'wp_audio_reader_cache_flushed', $flushed, $actions );

        return array(
            'flushed' => $flushed,
            'actions' => $actions,
        );
    }
}









