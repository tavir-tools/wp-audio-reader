<?php
/*
 * Admin – Help
 * Version: 0.6
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wp_audio_reader_render_help_page() {
    ?>
    <div class="wrap">
        <h1><?php _e( 'Audio Reader – Help', 'wp-audio-reader' ); ?></h1>
        <p><?php _e( 'Insert the shortcode [audio_reader] into your posts or pages. The plugin looks for /wp-content/uploads/audio/{slug}.mp3 by default.', 'wp-audio-reader' ); ?></p>
        <p><?php _e( 'Set a global or language-specific fallback MP3 URL in settings to avoid silent failures.', 'wp-audio-reader' ); ?></p>
        <p><?php _e( 'Use Appearance settings to choose Inline (📌) or Floating (⇔) default mode.', 'wp-audio-reader' ); ?></p>
    </div>
    <?php
}
