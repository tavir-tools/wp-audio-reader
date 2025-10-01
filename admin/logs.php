<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function wp_audio_reader_render_logs_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $logger = wp_audio_reader_logger();
    $opts   = get_option( 'wp_audio_reader_general', array() );

    $limit    = isset( $_GET['limit'] ) ? absint( $_GET['limit'] ) : 200;
    if ( $limit <= 0 ) {
        $limit = 200;
    }

    $contains = isset( $_GET['contains'] ) ? sanitize_text_field( wp_unslash( $_GET['contains'] ) ) : '';
    $decision = isset( $_GET['decision'] ) ? sanitize_key( wp_unslash( $_GET['decision'] ) ) : '';
    $levels   = array();
    if ( ! empty( $_GET['level'] ) ) {
        foreach ( (array) $_GET['level'] as $lvl ) {
            $lvl = sanitize_key( wp_unslash( $lvl ) );
            if ( $lvl ) {
                $levels[] = $lvl;
            }
        }
    }

    $entries = $logger->get_entries(
        array(
            'limit'    => $limit,
            'levels'   => $levels,
            'contains' => $contains,
            'decision' => $decision,
        )
    );

    $summary  = $logger->get_summary( $entries );
    $archives = $logger->get_archives();

    $privacy        = isset( $opts['log_privacy'] ) ? $opts['log_privacy'] : 'off';
    $privacy_labels = array(
        'off'  => __( 'Raw IP + hash', 'wp-audio-reader' ),
        'hash' => __( 'Hashed IP only', 'wp-audio-reader' ),
        'full' => __( 'Full anonymisation (no IP / user agent)', 'wp-audio-reader' ),
    );
    $privacy_label = isset( $privacy_labels[ $privacy ] ) ? $privacy_labels[ $privacy ] : $privacy;

    $retention       = isset( $opts['log_retention'] ) ? absint( $opts['log_retention'] ) : 0;
    $alerts_enabled  = ! empty( $opts['log_alert_enabled'] );
    $alert_threshold = isset( $opts['log_alert_threshold'] ) ? absint( $opts['log_alert_threshold'] ) : 0;
    $alert_window    = isset( $opts['log_alert_window'] ) ? absint( $opts['log_alert_window'] ) : 0;
    $log_path        = $logger->get_log_path();
    $log_dir         = trailingslashit( dirname( $log_path ) );
    $protected       = file_exists( $log_dir . '.htaccess' ) || file_exists( $log_dir . 'web.config' );

    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Audio Reader Logs', 'wp-audio-reader' ); ?></h1>

        <?php if ( isset( $_GET['war_log_deleted'] ) ) : ?>
            <?php
            $deleted = sanitize_text_field( wp_unslash( $_GET['war_log_deleted'] ) );
            $deleted = rawurldecode( $deleted );
            ?>
            <div class="notice notice-success is-dismissible">
                <p><?php printf( esc_html__( 'Deleted archive: %s', 'wp-audio-reader' ), '<code>' . esc_html( $deleted ) . '</code>' ); ?></p>
            </div>
        <?php endif; ?>

        <?php if ( isset( $_GET['war_log_error'] ) ) : ?>
            <div class="notice notice-error is-dismissible">
                <p>
                    <?php
                    $error_code = sanitize_key( wp_unslash( $_GET['war_log_error'] ) );
                    if ( 'missing_archive' === $error_code ) {
                        esc_html_e( 'Archive action failed because the file identifier was missing.', 'wp-audio-reader' );
                    } else {
                        esc_html_e( 'Archive action could not be completed.', 'wp-audio-reader' );
                    }
                    ?>
                </p>
            </div>
        <?php endif; ?>

        <p class="description">
            <?php
            printf(
                esc_html__( 'Log file path: %s', 'wp-audio-reader' ),
                '<code>' . esc_html( $log_path ) . '</code>'
            );
            ?>
        </p>
        <p class="description">
            <?php
            $alert_text = $alerts_enabled && $alert_threshold && $alert_window
                ? sprintf( esc_html__( 'enabled (%1$d errors / %2$d minutes)', 'wp-audio-reader' ), $alert_threshold, $alert_window )
                : esc_html__( 'disabled', 'wp-audio-reader' );

            printf(
                esc_html__( 'Privacy: %1$s. Retention: %2$s archives. Alerts: %3$s. Directory protection: %4$s.', 'wp-audio-reader' ),
                esc_html( $privacy_label ),
                $retention ? number_format_i18n( $retention ) : esc_html__( 'disabled', 'wp-audio-reader' ),
                esc_html( $alert_text ),
                $protected ? esc_html__( 'active', 'wp-audio-reader' ) : esc_html__( 'missing', 'wp-audio-reader' )
            );
            ?>
        </p>

        <form method="get" class="wp-audio-reader-log-filters" style="margin-bottom:20px;">
            <input type="hidden" name="page" value="wp_audio_reader_logs" />

            <label for="war-log-limit"><?php esc_html_e( 'Lines', 'wp-audio-reader' ); ?></label>
            <input type="number" id="war-log-limit" name="limit" value="<?php echo esc_attr( $limit ); ?>" min="10" max="1000" step="10" />

            <label for="war-log-level"><?php esc_html_e( 'Levels', 'wp-audio-reader' ); ?></label>
            <select id="war-log-level" name="level[]" multiple size="4" style="vertical-align:middle;">
                <?php
                $level_options = array( 'error', 'warning', 'info', 'debug' );
                foreach ( $level_options as $option ) {
                    printf(
                        '<option value="%1$s" %2$s>%3$s</option>',
                        esc_attr( $option ),
                        in_array( $option, $levels, true ) ? 'selected' : '',
                        esc_html( ucfirst( $option ) )
                    );
                }
                ?>
            </select>

            <label for="war-log-decision"><?php esc_html_e( 'Decision', 'wp-audio-reader' ); ?></label>
            <input type="text" id="war-log-decision" name="decision" value="<?php echo esc_attr( $decision ); ?>" placeholder="mp3, tts_attempt…" />

            <label for="war-log-contains"><?php esc_html_e( 'Search', 'wp-audio-reader' ); ?></label>
            <input type="text" id="war-log-contains" name="contains" value="<?php echo esc_attr( $contains ); ?>" placeholder="error_code, client…" />

            <button type="submit" class="button button-primary"><?php esc_html_e( 'Apply Filters', 'wp-audio-reader' ); ?></button>
        </form>

        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:10px;">
            <?php wp_nonce_field( 'wp_audio_reader_download_log' ); ?>
            <input type="hidden" name="action" value="wp_audio_reader_download_log" />
            <button type="submit" class="button">📥 <?php esc_html_e( 'Download log', 'wp-audio-reader' ); ?></button>
        </form>

        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:10px;">
            <?php wp_nonce_field( 'wp_audio_reader_export_log_csv' ); ?>
            <input type="hidden" name="action" value="wp_audio_reader_export_log_csv" />
            <input type="hidden" name="limit" value="<?php echo esc_attr( $limit ); ?>" />
            <input type="hidden" name="contains" value="<?php echo esc_attr( $contains ); ?>" />
            <input type="hidden" name="decision" value="<?php echo esc_attr( $decision ); ?>" />
            <?php foreach ( $levels as $lvl ) : ?>
                <input type="hidden" name="level[]" value="<?php echo esc_attr( $lvl ); ?>" />
            <?php endforeach; ?>
            <button type="submit" class="button">📄 <?php esc_html_e( 'Export CSV', 'wp-audio-reader' ); ?></button>
        </form>

        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;">
            <?php wp_nonce_field( 'wp_audio_reader_clear_log' ); ?>
            <input type="hidden" name="action" value="wp_audio_reader_clear_log" />
            <button type="submit" class="button button-secondary" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to clear the log?', 'wp-audio-reader' ) ); ?>');">🧹 <?php esc_html_e( 'Clear log', 'wp-audio-reader' ); ?></button>
        </form>

        <?php if ( $summary['total'] > 0 ) : ?>
            <div class="war-log-summary" style="margin-top:20px;">
                <h2><?php esc_html_e( 'Summary', 'wp-audio-reader' ); ?></h2>
                <p class="description">
                    <?php
                    printf(
                        esc_html__( 'Based on the last %1$d entries currently displayed below.', 'wp-audio-reader' ),
                        (int) $summary['total']
                    );
                    ?>
                </p>
                <div style="display:flex;flex-wrap:wrap;gap:20px;">
                    <table class="widefat striped" style="max-width:320px;flex:1 1 220px;">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Level', 'wp-audio-reader' ); ?></th>
                                <th style="width:90px;">#</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $summary['levels'] as $level_key => $count ) : ?>
                                <tr>
                                    <td><?php echo esc_html( ucfirst( $level_key ) ); ?></td>
                                    <td><?php echo esc_html( number_format_i18n( $count ) ); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <table class="widefat striped" style="max-width:360px;flex:1 1 260px;">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Decision', 'wp-audio-reader' ); ?></th>
                                <th style="width:90px;">#</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $decision_rows = array_slice( $summary['decisions'], 0, 10, true );
                            if ( empty( $decision_rows ) ) :
                                ?>
                                <tr>
                                    <td colspan="2"><?php esc_html_e( 'No decision data in this range.', 'wp-audio-reader' ); ?></td>
                                </tr>
                            <?php else : ?>
                                <?php foreach ( $decision_rows as $decision_key => $count ) : ?>
                                    <tr>
                                        <td><?php echo esc_html( $decision_key ); ?></td>
                                        <td><?php echo esc_html( number_format_i18n( $count ) ); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <div class="war-log-archives" style="margin:20px 0;">
            <h2><?php esc_html_e( 'Archives', 'wp-audio-reader' ); ?></h2>
            <p class="description"><?php esc_html_e( 'Rotated files are listed below and can be downloaded or deleted.', 'wp-audio-reader' ); ?></p>
            <?php if ( empty( $archives ) ) : ?>
                <p><?php esc_html_e( 'No archived log files were found.', 'wp-audio-reader' ); ?></p>
            <?php else : ?>
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'File', 'wp-audio-reader' ); ?></th>
                            <th><?php esc_html_e( 'Size', 'wp-audio-reader' ); ?></th>
                            <th><?php esc_html_e( 'Last modified', 'wp-audio-reader' ); ?></th>
                            <th><?php esc_html_e( 'Actions', 'wp-audio-reader' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $archives as $archive ) : ?>
                            <tr>
                                <td><code><?php echo esc_html( $archive['basename'] ); ?></code></td>
                                <td><?php echo esc_html( size_format( $archive['size'] ) ); ?></td>
                                <td><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $archive['modified'] ) ); ?></td>
                                <td>
                                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:6px;">
                                        <?php wp_nonce_field( 'wp_audio_reader_download_log_archive_' . $archive['basename'] ); ?>
                                        <input type="hidden" name="action" value="wp_audio_reader_download_log_archive" />
                                        <input type="hidden" name="archive" value="<?php echo esc_attr( $archive['basename'] ); ?>" />
                                        <button type="submit" class="button"><?php esc_html_e( 'Download', 'wp-audio-reader' ); ?></button>
                                    </form>
                                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;">
                                        <?php wp_nonce_field( 'wp_audio_reader_delete_log_archive_' . $archive['basename'] ); ?>
                                        <input type="hidden" name="action" value="wp_audio_reader_delete_log_archive" />
                                        <input type="hidden" name="archive" value="<?php echo esc_attr( $archive['basename'] ); ?>" />
                                        <button type="submit" class="button button-secondary" onclick="return confirm('<?php echo esc_js( __( 'Delete this archived log file?', 'wp-audio-reader' ) ); ?>');"><?php esc_html_e( 'Delete', 'wp-audio-reader' ); ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <hr />

        <table class="widefat striped">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Log entry', 'wp-audio-reader' ); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php if ( empty( $entries ) ) : ?>
                <tr>
                    <td><?php esc_html_e( 'No log entries found for the selected filters.', 'wp-audio-reader' ); ?></td>
                </tr>
            <?php else : ?>
                <?php foreach ( $entries as $line ) : ?>
                    <tr>
                        <td style="font-family:monospace;white-space:pre-wrap;word-break:break-word;"><?php echo esc_html( $line ); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}
