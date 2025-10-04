<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function wp_audio_reader_render_logs_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to access this page.', 'wp-audio-reader' ) );
    }

    $settings = wp_audio_reader_get_log_settings();
    $status   = wp_audio_reader_prepare_log_status( $settings );
    $view_entries = array();
    $view_requested = false;

    if ( isset( $_POST['wp_audio_reader_view_log'] ) ) {
        check_admin_referer( 'wp_audio_reader_view_log' );
        $view_entries   = wp_audio_reader_get_last_log_entries( 100, $settings );
        $view_requested = true;
    }

    $download_url = wp_nonce_url( admin_url( 'admin-post.php?action=wp_audio_reader_download_log' ), 'wp_audio_reader_download_log' );
    $delete_url   = wp_nonce_url( admin_url( 'admin-post.php?action=wp_audio_reader_delete_current_log' ), 'wp_audio_reader_delete_current_log' );
    $delete_old_url = wp_nonce_url( admin_url( 'admin-post.php?action=wp_audio_reader_delete_old_logs' ), 'wp_audio_reader_delete_old_logs' );
    $audit_results = get_transient( WP_AUDIO_READER_LOG_AUDIT_TRANSIENT );

    ?>
    <div class="wrap">
        <h1><?php echo esc_html__( 'Admin Logs', 'wp-audio-reader' ); ?></h1>

        <form method="post" action="options.php" class="wp-audio-reader-log-settings">
            <?php
            settings_fields( 'wp_audio_reader_logs_group' );
            ?>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php echo esc_html__( 'Enable logging', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr( WP_AUDIO_READER_LOG_SETTINGS_OPTION ); ?>[enabled]" value="1" <?php checked( ! empty( $settings['enabled'] ) ); ?>>
                            <?php echo esc_html__( 'Record administrative actions to the secure log file.', 'wp-audio-reader' ); ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__( 'Log storage path', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="text" class="regular-text code" name="<?php echo esc_attr( WP_AUDIO_READER_LOG_SETTINGS_OPTION ); ?>[directory]" value="<?php echo esc_attr( $settings['directory'] ); ?>" />
                        <p class="description"><?php echo esc_html__( 'Absolute directory inside wp-content/uploads or the plugin folder. Protected automatically with .htaccess.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__( 'Max log file size (MB)', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="number" min="1" max="512" step="0.5" name="<?php echo esc_attr( WP_AUDIO_READER_LOG_SETTINGS_OPTION ); ?>[max_size_mb]" value="<?php echo esc_attr( $settings['max_size_mb'] ); ?>" />
                        <p class="description"><?php echo esc_html__( 'When the file reaches this size the plugin stops writing and sends an alert.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__( 'Retention (months)', 'wp-audio-reader' ); ?></th>
                    <td>
                        <input type="number" min="1" max="36" name="<?php echo esc_attr( WP_AUDIO_READER_LOG_SETTINGS_OPTION ); ?>[retention_months]" value="<?php echo esc_attr( $settings['retention_months'] ); ?>" />
                        <p class="description"><?php echo esc_html__( 'Logs older than the selected number of months are deleted automatically.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__( 'Anonymize IPs', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr( WP_AUDIO_READER_LOG_SETTINGS_OPTION ); ?>[anonymize_ip]" value="1" <?php checked( ! empty( $settings['anonymize_ip'] ) ); ?>>
                            <?php echo esc_html__( 'Mask the last segment of IPv4/IPv6 addresses in the log.', 'wp-audio-reader' ); ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__( 'Email alert on error/limit', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr( WP_AUDIO_READER_LOG_SETTINGS_OPTION ); ?>[email_alert]" value="1" <?php checked( ! empty( $settings['email_alert'] ) ); ?>>
                            <?php echo esc_html__( 'Send an email to the site administrator when the log cannot be written or reaches the size limit.', 'wp-audio-reader' ); ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__( 'Enable i18n Audit', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr( WP_AUDIO_READER_LOG_SETTINGS_OPTION ); ?>[audit_enabled]" value="1" <?php checked( ! empty( $settings['audit_enabled'] ) ); ?>>
                            <?php echo esc_html__( 'Scan plugin strings and warn when English or Hungarian translations are missing.', 'wp-audio-reader' ); ?>
                        </label>
                    </td>
                </tr>
            </table>
            <?php submit_button( esc_html__( 'Save Log Settings', 'wp-audio-reader' ) ); ?>
        </form>

        <h2><?php echo esc_html__( 'Log status', 'wp-audio-reader' ); ?></h2>
        <table class="widefat striped" style="max-width:720px">
            <tbody>
                <tr>
                    <th><?php echo esc_html__( 'Current file', 'wp-audio-reader' ); ?></th>
                    <td><?php echo esc_html( $status['file_exists'] ? $status['file_path'] : __( 'Not created yet', 'wp-audio-reader' ) ); ?></td>
                </tr>
                <tr>
                    <th><?php echo esc_html__( 'File size', 'wp-audio-reader' ); ?></th>
                    <td><?php echo esc_html( $status['file_size_hr'] ); ?><?php if ( $status['max_size'] > 0 ) : ?> / <?php echo esc_html( $status['max_size_hr'] ); ?> (<?php echo esc_html( number_format_i18n( $status['percent'], 2 ) ); ?>%)<?php endif; ?></td>
                </tr>
                <tr>
                    <th><?php echo esc_html__( 'Log directory', 'wp-audio-reader' ); ?></th>
                    <td><?php echo esc_html( $status['directory'] ); ?></td>
                </tr>
                <tr>
                    <th><?php echo esc_html__( 'Next rotation', 'wp-audio-reader' ); ?></th>
                    <td><?php echo esc_html( $status['rotation'] ); ?></td>
                </tr>
            </tbody>
        </table>

        <p class="wp-audio-reader-log-actions">
            <a href="<?php echo esc_url( $download_url ); ?>" class="button button-primary"><?php echo esc_html__( 'Download current log', 'wp-audio-reader' ); ?></a>
            <a href="<?php echo esc_url( $delete_url ); ?>" class="button button-secondary" onclick="return confirm('<?php echo esc_js( __( 'Delete the current log file?', 'wp-audio-reader' ) ); ?>');"><?php echo esc_html__( 'Delete current log', 'wp-audio-reader' ); ?></a>
            <a href="<?php echo esc_url( $delete_old_url ); ?>" class="button" onclick="return confirm('<?php echo esc_js( __( 'Delete all log files older than the retention period?', 'wp-audio-reader' ) ); ?>');"><?php echo esc_html__( 'Delete old logs', 'wp-audio-reader' ); ?></a>
        </p>

        <form method="post" class="wp-audio-reader-view-log">
            <?php wp_nonce_field( 'wp_audio_reader_view_log' ); ?>
            <input type="hidden" name="wp_audio_reader_view_log" value="1" />
            <?php submit_button( esc_html__( 'View last 100 entries', 'wp-audio-reader' ), 'secondary', 'submit', false ); ?>
        </form>

        <?php if ( $view_requested ) : ?>
            <h2><?php echo esc_html__( 'Last 100 entries', 'wp-audio-reader' ); ?></h2>
            <?php if ( empty( $view_entries ) ) : ?>
                <p><?php echo esc_html__( 'The log file is currently empty.', 'wp-audio-reader' ); ?></p>
            <?php else : ?>
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th><?php echo esc_html__( 'Timestamp', 'wp-audio-reader' ); ?></th>
                            <th><?php echo esc_html__( 'User', 'wp-audio-reader' ); ?></th>
                            <th><?php echo esc_html__( 'Action', 'wp-audio-reader' ); ?></th>
                            <th><?php echo esc_html__( 'Context', 'wp-audio-reader' ); ?></th>
                            <th><?php echo esc_html__( 'Field', 'wp-audio-reader' ); ?></th>
                            <th><?php echo esc_html__( 'Change', 'wp-audio-reader' ); ?></th>
                            <th><?php echo esc_html__( 'Result', 'wp-audio-reader' ); ?></th>
                            <th><?php echo esc_html__( 'IP', 'wp-audio-reader' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $view_entries as $entry ) : ?>
                            <tr>
                                <td><?php echo esc_html( $entry['timestamp'] ); ?></td>
                                <td><?php echo esc_html( $entry['user'] ); ?></td>
                                <td><?php echo esc_html( $entry['action'] ); ?></td>
                                <td><?php echo esc_html( $entry['context'] ); ?></td>
                                <td><?php echo esc_html( $entry['field'] ); ?></td>
                                <td><?php echo esc_html( $entry['change'] ); ?></td>
                                <td><?php echo esc_html( $entry['result'] ); ?></td>
                                <td><?php echo esc_html( $entry['ip'] ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ( is_array( $audit_results ) ) : ?>
            <h2><?php echo esc_html__( 'i18n audit summary', 'wp-audio-reader' ); ?></h2>
            <table class="widefat striped" style="max-width:520px">
                <thead>
                    <tr>
                        <th><?php echo esc_html__( 'Locale', 'wp-audio-reader' ); ?></th>
                        <th><?php echo esc_html__( 'Covered strings', 'wp-audio-reader' ); ?></th>
                        <th><?php echo esc_html__( 'Missing', 'wp-audio-reader' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( array( 'en_US', 'hu_HU' ) as $locale ) : ?>
                        <?php if ( empty( $audit_results[ $locale ] ) ) { continue; } ?>
                        <tr>
                            <td><?php echo esc_html( $locale ); ?></td>
                            <td><?php echo esc_html( $audit_results[ $locale ]['covered'] ?? 0 ); ?></td>
                            <td><?php echo esc_html( count( $audit_results[ $locale ]['missing'] ?? array() ) ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <?php
}

