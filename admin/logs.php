<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/*
 * Admin – Logs
 * Version: 2.39.1
 */

function wp_audio_reader_render_logs_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to access this page.', 'wp-audio-reader' ) );
    }

    $settings   = wp_audio_reader_get_log_settings();
    $status     = wp_audio_reader_prepare_log_status( $settings );
    $log_files  = wp_audio_reader_get_log_files( $settings );
    $requested_file = isset( $_GET['log_file'] ) ? sanitize_text_field( wp_unslash( $_GET['log_file'] ) ) : '';

    $available_names = array_map(
        function( $file ) {
            return $file['name'];
        },
        $log_files
    );

    if ( $requested_file && in_array( $requested_file, $available_names, true ) ) {
        $selected_file = $requested_file;
    } elseif ( ! empty( $status['current_file'] ) ) {
        $selected_file = $status['current_file'];
    } elseif ( ! empty( $available_names ) ) {
        $selected_file = $available_names[0];
    } else {
        $selected_file = '';
    }

    $filter_user    = isset( $_GET['filter_user'] ) ? sanitize_text_field( wp_unslash( $_GET['filter_user'] ) ) : '';
    $filter_keyword = isset( $_GET['filter_keyword'] ) ? sanitize_text_field( wp_unslash( $_GET['filter_keyword'] ) ) : '';

    $filter_start = isset( $_GET['filter_start'] ) ? preg_replace( '/[^0-9\-]/', '', wp_unslash( $_GET['filter_start'] ) ) : '';
    if ( $filter_start && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $filter_start ) ) {
        $filter_start = '';
    }

    $filter_end = isset( $_GET['filter_end'] ) ? preg_replace( '/[^0-9\-]/', '', wp_unslash( $_GET['filter_end'] ) ) : '';
    if ( $filter_end && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $filter_end ) ) {
        $filter_end = '';
    }

    $entries_result = wp_audio_reader_query_log_entries(
        array(
            'file'       => $selected_file,
            'limit'      => 200,
            'user'       => $filter_user,
            'keyword'    => $filter_keyword,
            'start_date' => $filter_start,
            'end_date'   => $filter_end,
        ),
        $settings
    );

    $entries         = $entries_result['entries'];
    $available_users = $entries_result['users'];
    sort( $available_users, SORT_NATURAL | SORT_FLAG_CASE );
    $matched = intval( $entries_result['matched'] );
    $has_more = ! empty( $entries_result['has_more'] );

    $download_base = admin_url( 'admin-post.php?action=wp_audio_reader_download_log' );
    if ( $selected_file ) {
        $download_base = add_query_arg( 'log', rawurlencode( $selected_file ), $download_base );
    }
    $download_url = wp_nonce_url( $download_base, 'wp_audio_reader_download_log' . ( $selected_file ? '_' . $selected_file : '' ) );

    $delete_base = admin_url( 'admin-post.php?action=wp_audio_reader_delete_current_log' );
    if ( $selected_file ) {
        $delete_base = add_query_arg( 'log', rawurlencode( $selected_file ), $delete_base );
    }
    $delete_url = wp_nonce_url( $delete_base, 'wp_audio_reader_delete_current_log' . ( $selected_file ? '_' . $selected_file : '' ) );

    $delete_old_url = wp_nonce_url( admin_url( 'admin-post.php?action=wp_audio_reader_delete_old_logs' ), 'wp_audio_reader_delete_old_logs' );

    $filter_action = admin_url( 'admin.php' );

    ?>
    <div class="wrap">
        <?php wp_audio_reader_admin_header( 'logs' ); ?>
        <h1><?php echo esc_html__( 'Admin Logs', 'wp-audio-reader' ); ?></h1>

        <?php if ( empty( $settings['enabled'] ) ) : ?>
            <div class="notice notice-warning"><p><?php echo esc_html__( 'Admin logging is disabled. Enable it in General Settings.', 'wp-audio-reader' ); ?></p></div>
        <?php endif; ?>

        <form method="post" action="options.php" class="wp-audio-reader-log-settings">
            <?php settings_fields( 'wp_audio_reader_logs_group' ); ?>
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
                        <p class="description"><?php echo esc_html__( 'When the file reaches this size the plugin stops writing and emails a warning.', 'wp-audio-reader' ); ?></p>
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
            </table>
            <?php submit_button( esc_html__( 'Save Log Settings', 'wp-audio-reader' ) ); ?>
        </form>

        <?php if ( $status['over_limit'] ) : ?>
            <div class="notice notice-error"><p><?php echo esc_html__( '⚠ Log file exceeds maximum size. Please download or clear.', 'wp-audio-reader' ); ?></p></div>
        <?php endif; ?>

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
            <a href="<?php echo esc_url( $download_url ); ?>" class="button button-primary"><?php echo esc_html__( 'Download selected log', 'wp-audio-reader' ); ?></a>
            <a href="<?php echo esc_url( $delete_url ); ?>" class="button button-secondary" onclick="return confirm('<?php echo esc_js( __( 'Delete the selected log file?', 'wp-audio-reader' ) ); ?>');"><?php echo esc_html__( 'Reset selected log', 'wp-audio-reader' ); ?></a>
            <a href="<?php echo esc_url( $delete_old_url ); ?>" class="button" onclick="return confirm('<?php echo esc_js( __( 'Delete all log files older than the retention period?', 'wp-audio-reader' ) ); ?>');"><?php echo esc_html__( 'Delete old logs', 'wp-audio-reader' ); ?></a>
        </p>

        <form method="get" action="<?php echo esc_url( $filter_action ); ?>" class="wp-audio-reader-log-filters">
            <input type="hidden" name="page" value="wp_audio_reader_logs" />
            <h2><?php echo esc_html__( 'Filter log entries', 'wp-audio-reader' ); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="wp-audio-reader-log-file"><?php echo esc_html__( 'Log file', 'wp-audio-reader' ); ?></label></th>
                    <td>
                        <select id="wp-audio-reader-log-file" name="log_file">
                            <?php if ( empty( $log_files ) ) : ?>
                                <option value="" <?php selected( $selected_file, '' ); ?>><?php echo esc_html__( 'Current month (auto-generated)', 'wp-audio-reader' ); ?></option>
                            <?php endif; ?>
                            <?php foreach ( $log_files as $file ) : ?>
                                <option value="<?php echo esc_attr( $file['name'] ); ?>" <?php selected( $selected_file, $file['name'] ); ?>><?php echo esc_html( sprintf( '%1$s (%2$s)', $file['name'], $file['size_hr'] ) ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="wp-audio-reader-filter-user"><?php echo esc_html__( 'User', 'wp-audio-reader' ); ?></label></th>
                    <td>
                        <input type="text" id="wp-audio-reader-filter-user" name="filter_user" value="<?php echo esc_attr( $filter_user ); ?>" list="wp-audio-reader-log-users" class="regular-text" />
                        <datalist id="wp-audio-reader-log-users">
                            <?php foreach ( $available_users as $user_name ) : ?>
                                <option value="<?php echo esc_attr( $user_name ); ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="wp-audio-reader-filter-keyword"><?php echo esc_html__( 'Keyword', 'wp-audio-reader' ); ?></label></th>
                    <td>
                        <input type="text" id="wp-audio-reader-filter-keyword" name="filter_keyword" value="<?php echo esc_attr( $filter_keyword ); ?>" class="regular-text" />
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__( 'Date range', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label>
                            <span class="screen-reader-text"><?php echo esc_html__( 'Start date', 'wp-audio-reader' ); ?></span>
                            <input type="date" name="filter_start" value="<?php echo esc_attr( $filter_start ); ?>" />
                        </label>
                        <span class="wp-audio-reader-filter-separator">→</span>
                        <label>
                            <span class="screen-reader-text"><?php echo esc_html__( 'End date', 'wp-audio-reader' ); ?></span>
                            <input type="date" name="filter_end" value="<?php echo esc_attr( $filter_end ); ?>" />
                        </label>
                        <p class="description"><?php echo esc_html__( 'Use YYYY-MM-DD format to limit the results to a specific window.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
            </table>
            <?php submit_button( esc_html__( 'Apply filters', 'wp-audio-reader' ), 'primary', '', false ); ?>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=wp_audio_reader_logs' ) ); ?>" class="button"><?php echo esc_html__( 'Reset filters', 'wp-audio-reader' ); ?></a>
        </form>

        <h2><?php echo esc_html__( 'Log entries', 'wp-audio-reader' ); ?></h2>
        <?php if ( empty( $entries ) ) : ?>
            <p><?php echo esc_html__( 'No log entries match the current filters.', 'wp-audio-reader' ); ?></p>
        <?php else : ?>
            <table class="widefat striped wp-audio-reader-log-table">
                <thead>
                    <tr>
                        <th><?php echo esc_html__( 'Timestamp', 'wp-audio-reader' ); ?></th>
                        <th><?php echo esc_html__( 'User', 'wp-audio-reader' ); ?></th>
                        <th><?php echo esc_html__( 'Action', 'wp-audio-reader' ); ?></th>
                        <th><?php echo esc_html__( 'Context', 'wp-audio-reader' ); ?></th>
                        <th><?php echo esc_html__( 'Field', 'wp-audio-reader' ); ?></th>
                        <th><?php echo esc_html__( 'Change', 'wp-audio-reader' ); ?></th>
                        <th><?php echo esc_html__( 'Status', 'wp-audio-reader' ); ?></th>
                        <th><?php echo esc_html__( 'IP', 'wp-audio-reader' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $entries as $entry ) : ?>
                        <tr class="wp-audio-reader-log-row status-<?php echo esc_attr( $entry['status'] ); ?>">
                            <td><?php echo esc_html( $entry['timestamp'] ); ?></td>
                            <td><?php echo esc_html( $entry['user_name'] ); ?></td>
                            <td><?php echo esc_html( $entry['action'] ); ?></td>
                            <td><?php echo esc_html( $entry['context'] ); ?></td>
                            <td><?php echo esc_html( $entry['field'] ); ?></td>
                            <td><?php echo esc_html( $entry['change'] ); ?></td>
                            <td><?php echo esc_html( ucfirst( $entry['status'] ) ); ?></td>
                            <td><?php echo esc_html( $entry['ip'] ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="description">
                <?php
                if ( $has_more ) {
                    printf(
                        esc_html__( 'Showing the latest %1$d of %2$d matching entries. Narrow the filters to refine the results.', 'wp-audio-reader' ),
                        count( $entries ),
                        $matched
                    );
                } else {
                    printf(
                        esc_html__( 'Displaying %1$d matching entries.', 'wp-audio-reader' ),
                        $matched
                    );
                }
                ?>
            </p>
        <?php endif; ?>

        <h2><?php echo esc_html__( 'Available log files', 'wp-audio-reader' ); ?></h2>
        <?php if ( empty( $log_files ) ) : ?>
            <p><?php echo esc_html__( 'No archived log files yet – a new one is created every month.', 'wp-audio-reader' ); ?></p>
        <?php else : ?>
            <table class="widefat striped wp-audio-reader-log-archive">
                <thead>
                    <tr>
                        <th><?php echo esc_html__( 'File', 'wp-audio-reader' ); ?></th>
                        <th><?php echo esc_html__( 'Size', 'wp-audio-reader' ); ?></th>
                        <th><?php echo esc_html__( 'Last modified', 'wp-audio-reader' ); ?></th>
                        <th><?php echo esc_html__( 'Actions', 'wp-audio-reader' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $log_files as $file ) :
                        $file_download = wp_nonce_url(
                            add_query_arg(
                                array(
                                    'action' => 'wp_audio_reader_download_log',
                                    'log'    => rawurlencode( $file['name'] ),
                                ),
                                admin_url( 'admin-post.php' )
                            ),
                            'wp_audio_reader_download_log_' . $file['name']
                        );
                        $file_delete = wp_nonce_url(
                            add_query_arg(
                                array(
                                    'action' => 'wp_audio_reader_delete_current_log',
                                    'log'    => rawurlencode( $file['name'] ),
                                ),
                                admin_url( 'admin-post.php' )
                            ),
                            'wp_audio_reader_delete_current_log_' . $file['name']
                        );
                        ?>
                        <tr<?php if ( $selected_file === $file['name'] ) : ?> class="current"<?php endif; ?>>
                            <td><?php echo esc_html( $file['name'] ); ?></td>
                            <td><?php echo esc_html( $file['size_hr'] ); ?></td>
                            <td><?php echo esc_html( wp_date( 'Y-m-d H:i', $file['modified'] ) ); ?></td>
                            <td>
                                <a class="button button-small" href="<?php echo esc_url( $file_download ); ?>"><?php echo esc_html__( 'Download', 'wp-audio-reader' ); ?></a>
                                <a class="button button-small" href="<?php echo esc_url( $file_delete ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this log file?', 'wp-audio-reader' ) ); ?>');"><?php echo esc_html__( 'Delete', 'wp-audio-reader' ); ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <?php
}

