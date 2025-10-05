<?php
/**
 * Shared admin helpers.
 * Version: 2.41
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
            /* translators: %1$s: linked author name, %2$s: plugin version number. */
            __( 'WP Audio Reader by %1$s — v%2$s', 'wp-audio-reader' ),
            '<a href="https://www.tavir.hu" target="_blank" rel="noopener noreferrer">TavIR</a>',
            esc_html( WP_AUDIO_READER_VERSION )
        );

        echo '<div class="wp-audio-reader-admin-header">';
        echo '<h1 class="wp-audio-reader-admin-heading">' . wp_kses_post( $heading ) . '</h1>';
        echo '<nav class="wp-audio-reader-admin-nav" aria-label="' . esc_attr__( 'WP Audio Reader navigation', 'wp-audio-reader' ) . '">';

        $links = array();
        foreach ( $pages as $slug => $page ) {
            $label = esc_html( $page['label'] );
            $url   = esc_url( $page['url'] );
            if ( $slug === $active ) {
                $links[] = '<strong class="current">' . $label . '</strong>';
            } else {
                $links[] = '<a href="' . $url . '">' . $label . '</a>';
            }
        }

        echo implode( ' <span class="separator">|</span> ', $links );
        echo '</nav>';
        echo '</div>';
    }
}

if ( ! function_exists( 'wp_audio_reader_flush_detected_caches' ) ) {
    /**
     * Flushes known WordPress caching plugins after settings change.
     *
     * @return bool Whether at least one cache flush routine ran.
     */
    function wp_audio_reader_flush_detected_caches() {
        $flushed = false;

        if ( function_exists( 'wp_cache_flush' ) ) {
            wp_cache_flush();
            $flushed = true;
        }

        if ( function_exists( 'wp_cache_clear_cache' ) ) { // WP Super Cache.
            wp_cache_clear_cache();
            $flushed = true;
        }

        if ( function_exists( 'rocket_clean_domain' ) ) { // WP Rocket.
            rocket_clean_domain();
            $flushed = true;
        }

        if ( function_exists( 'w3tc_flush_all' ) ) { // W3 Total Cache.
            w3tc_flush_all();
            $flushed = true;
        }

        if ( class_exists( '\\LiteSpeed_Cache_API' ) && method_exists( '\\LiteSpeed_Cache_API', 'purge_all' ) ) {
            \LiteSpeed_Cache_API::purge_all();
            $flushed = true;
        }

        if ( class_exists( '\\SiteGround_Optimizer\\Supercacher\\Supercacher' ) && method_exists( '\\SiteGround_Optimizer\\Supercacher\\Supercacher', 'purge_cache' ) ) {
            \SiteGround_Optimizer\Supercacher\Supercacher::purge_cache();
            $flushed = true;
        }

        /**
         * Fires after WP Audio Reader triggers cache flush routines.
         *
         * @param bool $flushed Whether a cache flush was attempted.
         */
        do_action( 'wp_audio_reader_cache_flushed', $flushed );

        return $flushed;
    }
}
