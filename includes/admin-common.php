<?php
/**
 * Shared admin helpers.
 * Version: 2.39.1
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

        $version_label = sprintf(
            __( 'WP Audio Reader — Version %s', 'wp-audio-reader' ),
            WP_AUDIO_READER_VERSION
        );

        $author_label = __( 'Author: Cseh Róbert / TavIR', 'wp-audio-reader' );
        $website_label = __( 'Website: https://www.tavir.hu', 'wp-audio-reader' );

        echo '<div class="wp-audio-reader-admin-header">';
        echo '<h1>' . esc_html( $version_label ) . '</h1>';
        echo '<p class="wp-audio-reader-admin-meta">';
        echo '<span class="wp-audio-reader-admin-author">' . esc_html( $author_label ) . '</span> ';
        echo '<span class="wp-audio-reader-admin-website"><a href="https://www.tavir.hu" target="_blank" rel="noopener noreferrer">' . esc_html( $website_label ) . '</a></span>';
        echo '</p>';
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
