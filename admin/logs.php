<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/*
 * Admin – Logs
 * Version: 2.51
 */

function wp_audio_reader_render_logs_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to access this page.', 'wp-audio-reader' ) );
    }

    $base_url   = admin_url( 'admin.php?page=wp_audio_reader_logs' );
    $tab_param  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'admin';
    $allowed    = array( 'admin', 'user' );
    $active_tab = in_array( $tab_param, $allowed, true ) ? $tab_param : 'admin';

    $admin_link = $base_url;
    $user_link  = add_query_arg( 'tab', 'user', $base_url );
    ?>
    <div class="wrap">
        <?php wp_audio_reader_admin_header( 'logs' ); ?>
        <h1><?php echo esc_html__( 'Logs', 'wp-audio-reader' ); ?></h1>

        <h2 class="nav-tab-wrapper">
            <a href="<?php echo esc_url( $admin_link ); ?>" class="nav-tab<?php echo ( 'admin' === $active_tab ) ? ' nav-tab-active' : ''; ?>"><?php echo esc_html__( 'Admin logs', 'wp-audio-reader' ); ?></a>
            <a href="<?php echo esc_url( $user_link ); ?>" class="nav-tab<?php echo ( 'user' === $active_tab ) ? ' nav-tab-active' : ''; ?>"><?php echo esc_html__( 'User activity logs', 'wp-audio-reader' ); ?></a>
        </h2>

        <?php if ( 'user' === $active_tab ) : ?>
            <?php
            $user_settings = wp_audio_reader_get_user_log_settings();
            $user_status   = wp_audio_reader_prepare_user_log_status( $user_settings );
            $user_files    = wp_audio_reader_get_user_log_files( $user_settings );

            $user_requested_file = isset( $_GET['user_log_file'] ) ? sanitize_text_field( wp_unslash( $_GET['user_log_file'] ) ) : '';
            $user_file_names     = array_map(
                function ( $file ) {
                    return $file['name'];
                },
                $user_files
            );

            if ( $user_requested_file && in_array( $user_requested_file, $user_file_names, true ) ) {
                $user_selected_file = $user_requested_file;
            } elseif ( ! empty( $user_status['current_file'] ) ) {
                $user_selected_file = $user_status['current_file'];
            } elseif ( ! empty( $user_file_names ) ) {
                $user_selected_file = $user_file_names[0];
            } else {
                $user_selected_file = '';
            }

            $user_filter_name   = isset( $_GET['user_filter_name'] ) ? sanitize_text_field( wp_unslash( $_GET['user_filter_name'] ) ) : '';
            $user_filter_event       = isset( $_GET['user_filter_event'] ) ? sanitize_text_field( wp_unslash( $_GET['user_filter_event'] ) ) : '';
            $user_filter_status      = isset( $_GET['user_filter_status'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_GET['user_filter_status'] ) ) ) : '';
            $user_filter_type        = isset( $_GET['user_filter_type'] ) ? sanitize_key( wp_unslash( $_GET['user_filter_type'] ) ) : '';
            $user_filter_entry_type  = isset( $_GET['user_filter_entry_type'] ) ? sanitize_key( wp_unslash( $_GET['user_filter_entry_type'] ) ) : '';
            $user_filter_url  = isset( $_GET['user_filter_url'] ) ? sanitize_text_field( wp_unslash( $_GET['user_filter_url'] ) ) : '';

            $user_filter_start = isset( $_GET['user_filter_start'] ) ? preg_replace( '/[^0-9\-]/', '', wp_unslash( $_GET['user_filter_start'] ) ) : '';
            if ( $user_filter_start && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $user_filter_start ) ) {
                $user_filter_start = '';
            }

            $user_filter_end = isset( $_GET['user_filter_end'] ) ? preg_replace( '/[^0-9\-]/', '', wp_unslash( $_GET['user_filter_end'] ) ) : '';
            if ( $user_filter_end && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $user_filter_end ) ) {
                $user_filter_end = '';
            }

            $user_per_page_options = array( 10, 25, 50, 100, 500, 1000 );
            $requested_user_per_page = isset( $_GET['user_per_page'] ) ? intval( $_GET['user_per_page'] ) : 10;
            if ( ! in_array( $requested_user_per_page, $user_per_page_options, true ) ) {
                $requested_user_per_page = 10;
            }

            $requested_user_page = isset( $_GET['user_paged'] ) ? max( 1, intval( $_GET['user_paged'] ) ) : 1;

            $user_entries_result = wp_audio_reader_query_user_log_entries(
                array(
                    'file'       => $user_selected_file,
                    'per_page'   => $requested_user_per_page,
                    'page'       => $requested_user_page,
                    'user'       => $user_filter_name,
                    'event'      => $user_filter_event,
                    'level'      => $user_filter_status,
                    'type'       => $user_filter_type,
                    'entry_type' => $user_filter_entry_type,
                    'page_url'   => $user_filter_url,
                    'start_date' => $user_filter_start,
                    'end_date'   => $user_filter_end,
                ),
                $user_settings
            );

            $user_entries = $user_entries_result['entries'];
            $user_users   = $user_entries_result['users'];
            $user_events  = $user_entries_result['events'];
            $user_levels  = isset( $user_entries_result['levels'] ) ? (array) $user_entries_result['levels'] : array();
            $user_types   = isset( $user_entries_result['types'] ) ? (array) $user_entries_result['types'] : array();
            $user_entry_types = isset( $user_entries_result['entry_types'] ) ? (array) $user_entries_result['entry_types'] : array();
            sort( $user_users, SORT_NATURAL | SORT_FLAG_CASE );
            sort( $user_events, SORT_NATURAL | SORT_FLAG_CASE );
            sort( $user_levels, SORT_NATURAL | SORT_FLAG_CASE );
            sort( $user_types, SORT_NATURAL | SORT_FLAG_CASE );
            sort( $user_entry_types, SORT_NATURAL | SORT_FLAG_CASE );
            $user_matched  = intval( $user_entries_result['matched'] );
            $user_total_records = intval( $user_entries_result['total'] );

            $user_total_pages = $requested_user_per_page > 0 ? (int) ceil( max( 0, $user_matched ) / $requested_user_per_page ) : 1;
            if ( $user_total_pages < 1 ) {
                $user_total_pages = 1;
            }

            if ( $requested_user_page > $user_total_pages ) {
                $requested_user_page = $user_total_pages;
                $user_entries_result = wp_audio_reader_query_user_log_entries(
                    array(
                        'file'       => $user_selected_file,
                        'per_page'   => $requested_user_per_page,
                        'page'       => $requested_user_page,
                        'user'       => $user_filter_name,
                        'event'      => $user_filter_event,
                        'level'      => $user_filter_status,
                        'type'       => $user_filter_type,
                        'entry_type' => $user_filter_entry_type,
                        'page_url'   => $user_filter_url,
                        'start_date' => $user_filter_start,
                        'end_date'   => $user_filter_end,
                    ),
                    $user_settings
                );
                $user_entries = $user_entries_result['entries'];
                $user_users   = $user_entries_result['users'];
                sort( $user_users, SORT_NATURAL | SORT_FLAG_CASE );
                $user_events  = $user_entries_result['events'];
                sort( $user_events, SORT_NATURAL | SORT_FLAG_CASE );
                $user_levels  = isset( $user_entries_result['levels'] ) ? (array) $user_entries_result['levels'] : array();
                sort( $user_levels, SORT_NATURAL | SORT_FLAG_CASE );
                $user_matched  = intval( $user_entries_result['matched'] );
                $user_total_records = intval( $user_entries_result['total'] );
                $user_types         = isset( $user_entries_result['types'] ) ? (array) $user_entries_result['types'] : array();
                sort( $user_types, SORT_NATURAL | SORT_FLAG_CASE );
                $user_entry_types   = isset( $user_entries_result['entry_types'] ) ? (array) $user_entries_result['entry_types'] : array();
                sort( $user_entry_types, SORT_NATURAL | SORT_FLAG_CASE );
            }


            $user_download_base = admin_url( 'admin-post.php?action=wp_audio_reader_download_user_log' );
            if ( $user_selected_file ) {
                $user_download_base = add_query_arg( 'log', rawurlencode( $user_selected_file ), $user_download_base );
            }
            $user_download_url = wp_nonce_url( $user_download_base, 'wp_audio_reader_download_user_log' . ( $user_selected_file ? '_' . $user_selected_file : '' ) );

            $user_delete_base = admin_url( 'admin-post.php?action=wp_audio_reader_delete_user_log' );
            if ( $user_selected_file ) {
                $user_delete_base = add_query_arg( 'log', rawurlencode( $user_selected_file ), $user_delete_base );
            }
            $user_delete_url = wp_nonce_url( $user_delete_base, 'wp_audio_reader_delete_user_log' . ( $user_selected_file ? '_' . $user_selected_file : '' ) );

            $user_delete_old_url = wp_nonce_url( admin_url( 'admin-post.php?action=wp_audio_reader_delete_old_user_logs' ), 'wp_audio_reader_delete_old_user_logs' );

            $user_filter_action = add_query_arg( 'tab', 'user', $base_url );

            $user_pagination_args = array(
                'page'             => 'wp_audio_reader_logs',
                'tab'              => 'user',
                'user_log_file'    => $user_selected_file,
                'user_filter_name' => $user_filter_name,
                'user_filter_event'=> $user_filter_event,
                'user_filter_status' => $user_filter_status,
                'user_filter_type' => $user_filter_type,
                'user_filter_entry_type' => $user_filter_entry_type,
                'user_filter_url'  => $user_filter_url,
                'user_filter_start'=> $user_filter_start,
                'user_filter_end'  => $user_filter_end,
                'user_per_page'    => $requested_user_per_page,
            );

            $user_pagination_args = array_filter(
                $user_pagination_args,
                function ( $value ) {
                    return ! ( null === $value || '' === $value );
                }
            );

            $user_pagination_links = '';
            if ( $user_total_pages > 1 ) {
                $user_pagination_links = paginate_links(
                    array(
                        'base'      => add_query_arg( array_merge( $user_pagination_args, array( 'user_paged' => '%#%' ) ), admin_url( 'admin.php' ) ),
                        'format'    => '',
                        'current'   => $requested_user_page,
                        'total'     => $user_total_pages,
                        'add_args'  => false,
                        'prev_text' => '&laquo;',
                        'next_text' => '&raquo;',
                    )
                );
            }
            ?>

            <?php if ( empty( $user_settings['enabled'] ) ) : ?>
                <div class="notice notice-warning"><p><?php echo esc_html__( 'User activity logging is disabled. Enable it below to start collecting events.', 'wp-audio-reader' ); ?></p></div>
            <?php endif; ?>

            <form method="post" action="options.php" class="wp-audio-reader-log-settings">
                <?php settings_fields( 'wp_audio_reader_user_logs_group' ); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php echo esc_html__( 'Enable user logging', 'wp-audio-reader' ); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo esc_attr( WP_AUDIO_READER_USER_LOG_SETTINGS_OPTION ); ?>[enabled]" value="1" <?php checked( ! empty( $user_settings['enabled'] ) ); ?>>
                                <?php echo esc_html__( 'Capture playback actions, page timings, and JavaScript errors.', 'wp-audio-reader' ); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="wp-audio-reader-user-filter-status"><?php echo esc_html__( 'Status', 'wp-audio-reader' ); ?></label></th>
                        <td>
                            <select id="wp-audio-reader-user-filter-status" name="user_filter_status">
                                <option value="" <?php selected( $user_filter_status, '' ); ?>><?php echo esc_html__( 'All statuses', 'wp-audio-reader' ); ?></option>
                                <?php foreach ( $user_levels as $level_label ) :
                                    $level_value = strtoupper( $level_label );
                                    ?>
                                    <option value="<?php echo esc_attr( $level_value ); ?>" <?php selected( $user_filter_status, $level_value ); ?>><?php echo esc_html( $level_value ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php echo esc_html__( 'User log storage path', 'wp-audio-reader' ); ?></th>
                        <td>
                            <input type="text" class="regular-text code" name="<?php echo esc_attr( WP_AUDIO_READER_USER_LOG_SETTINGS_OPTION ); ?>[directory]" value="<?php echo esc_attr( $user_settings['directory'] ); ?>" />
                            <p class="description"><?php echo esc_html__( 'Must reside within wp-content/uploads or the plugin directory. Protected automatically.', 'wp-audio-reader' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php echo esc_html__( 'Max user log size (MB)', 'wp-audio-reader' ); ?></th>
                        <td>
                            <input type="number" min="1" max="512" step="0.5" name="<?php echo esc_attr( WP_AUDIO_READER_USER_LOG_SETTINGS_OPTION ); ?>[max_size_mb]" value="<?php echo esc_attr( $user_settings['max_size_mb'] ); ?>" />
                            <p class="description"><?php echo esc_html__( 'Logging stops and an alert is sent when the file exceeds this value.', 'wp-audio-reader' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php echo esc_html__( 'Retention (months)', 'wp-audio-reader' ); ?></th>
                        <td>
                            <input type="number" min="1" max="36" name="<?php echo esc_attr( WP_AUDIO_READER_USER_LOG_SETTINGS_OPTION ); ?>[retention_months]" value="<?php echo esc_attr( $user_settings['retention_months'] ); ?>" />
                            <p class="description"><?php echo esc_html__( 'Older user log archives are deleted automatically after this many months.', 'wp-audio-reader' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php echo esc_html__( 'GDPR anonymization', 'wp-audio-reader' ); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo esc_attr( WP_AUDIO_READER_USER_LOG_SETTINGS_OPTION ); ?>[anonymize_ip]" value="1" <?php checked( ! empty( $user_settings['anonymize_ip'] ) ); ?>>
                                <?php echo esc_html__( 'Mask IP addresses before storing them.', 'wp-audio-reader' ); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php echo esc_html__( 'Log level', 'wp-audio-reader' ); ?></th>
                        <td>
                            <select name="<?php echo esc_attr( WP_AUDIO_READER_USER_LOG_SETTINGS_OPTION ); ?>[log_level]">
                                <?php
                                $levels = array(
                                    'ERROR' => __( 'Errors only', 'wp-audio-reader' ),
                                    'INFO'  => __( 'Errors and usage', 'wp-audio-reader' ),
                                    'DEBUG' => __( 'Debug (verbose)', 'wp-audio-reader' ),
                                );
                                foreach ( $levels as $value => $label ) {
                                    printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $user_settings['log_level'], $value, false ), esc_html( $label ) );
                                }
                                ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php echo esc_html__( 'Email alerts', 'wp-audio-reader' ); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo esc_attr( WP_AUDIO_READER_USER_LOG_SETTINGS_OPTION ); ?>[email_alert]" value="1" <?php checked( ! empty( $user_settings['email_alert'] ) ); ?>>
                                <?php echo esc_html__( 'Send an email when log errors or corruption are detected.', 'wp-audio-reader' ); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php echo esc_html__( 'JS error alert threshold', 'wp-audio-reader' ); ?></th>
                        <td>
                            <input type="number" min="1" max="100" name="<?php echo esc_attr( WP_AUDIO_READER_USER_LOG_SETTINGS_OPTION ); ?>[error_threshold]" value="<?php echo esc_attr( $user_settings['error_threshold'] ); ?>" />
                            <p class="description"><?php echo esc_html__( 'Number of errors per hour that triggers an email notification.', 'wp-audio-reader' ); ?></p>
                        </td>
                    </tr>
                </table>
                <?php submit_button( esc_html__( 'Save user log settings', 'wp-audio-reader' ) ); ?>
            </form>

            <?php if ( ! empty( $user_status['over_limit'] ) ) : ?>
                <div class="notice notice-error"><p><?php echo esc_html__( '⚠ User log file exceeds the configured size. Please download or clear it.', 'wp-audio-reader' ); ?></p></div>
            <?php elseif ( ! empty( $user_status['near_limit'] ) && $user_status['max_size'] > 0 ) : ?>
                <div class="notice notice-warning"><p><?php printf( esc_html__( 'User activity log is %1$s%% of the configured limit (%2$s). Consider rotating or downloading it.', 'wp-audio-reader' ), esc_html( number_format_i18n( $user_status['percent'], 1 ) ), esc_html( $user_status['max_size_hr'] ) ); ?></p></div>
            <?php endif; ?>

            <h2><?php echo esc_html__( 'User log status', 'wp-audio-reader' ); ?></h2>
            <table class="widefat striped">
                <tbody>
                    <tr>
                        <th><?php echo esc_html__( 'Current file', 'wp-audio-reader' ); ?></th>
                        <td><?php echo esc_html( $user_status['file_exists'] ? $user_status['file_path'] : __( 'Not created yet', 'wp-audio-reader' ) ); ?></td>
                    </tr>
                    <tr>
                        <th><?php echo esc_html__( 'File size', 'wp-audio-reader' ); ?></th>
                        <td><?php echo esc_html( $user_status['file_size_hr'] ); ?><?php if ( $user_status['max_size'] > 0 ) : ?> / <?php echo esc_html( $user_status['max_size_hr'] ); ?> (<?php echo esc_html( number_format_i18n( $user_status['percent'], 2 ) ); ?>%)<?php endif; ?></td>
                    </tr>
                    <tr>
                        <th><?php echo esc_html__( 'Log directory', 'wp-audio-reader' ); ?></th>
                        <td><?php echo esc_html( $user_status['directory'] ); ?></td>
                    </tr>
                </tbody>
            </table>

            <p class="wp-audio-reader-log-actions">
                <a href="<?php echo esc_url( $user_download_url ); ?>" class="button button-primary"><?php echo esc_html__( 'Download selected user log', 'wp-audio-reader' ); ?></a>
                <a href="<?php echo esc_url( $user_delete_url ); ?>" class="button button-secondary" onclick="return confirm('<?php echo esc_js( __( 'Delete the selected user log file?', 'wp-audio-reader' ) ); ?>');"><?php echo esc_html__( 'Clear selected user log', 'wp-audio-reader' ); ?></a>
                <a href="<?php echo esc_url( $user_delete_old_url ); ?>" class="button" onclick="return confirm('<?php echo esc_js( __( 'Delete user log archives older than the retention period?', 'wp-audio-reader' ) ); ?>');"><?php echo esc_html__( 'Delete old user logs', 'wp-audio-reader' ); ?></a>
            </p>

            <form method="get" action="<?php echo esc_url( $user_filter_action ); ?>" class="wp-audio-reader-log-filters">
                <input type="hidden" name="page" value="wp_audio_reader_logs" />
                <input type="hidden" name="tab" value="user" />
                <input type="hidden" name="user_paged" value="1" />
                <h2><?php echo esc_html__( 'Filter user log entries', 'wp-audio-reader' ); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="wp-audio-reader-user-log-file"><?php echo esc_html__( 'Log file', 'wp-audio-reader' ); ?></label></th>
                        <td>
                            <select id="wp-audio-reader-user-log-file" name="user_log_file">
                                <?php if ( empty( $user_files ) ) : ?>
                                    <option value="" <?php selected( $user_selected_file, '' ); ?>><?php echo esc_html__( 'Current month (auto-generated)', 'wp-audio-reader' ); ?></option>
                                <?php endif; ?>
                                <?php foreach ( $user_files as $file ) : ?>
                                    <option value="<?php echo esc_attr( $file['name'] ); ?>" <?php selected( $user_selected_file, $file['name'] ); ?>><?php echo esc_html( sprintf( '%1$s (%2$s)', $file['name'], $file['size_hr'] ) ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="wp-audio-reader-user-per-page"><?php echo esc_html__( 'Entries per page', 'wp-audio-reader' ); ?></label></th>
                        <td>
                            <select id="wp-audio-reader-user-per-page" name="user_per_page">
                                <?php foreach ( $user_per_page_options as $option ) : ?>
                                    <option value="<?php echo esc_attr( $option ); ?>" <?php selected( $requested_user_per_page, $option ); ?>><?php echo esc_html( number_format_i18n( $option ) ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="wp-audio-reader-user-filter-name"><?php echo esc_html__( 'User / session', 'wp-audio-reader' ); ?></label></th>
                        <td>
                            <input type="text" id="wp-audio-reader-user-filter-name" name="user_filter_name" value="<?php echo esc_attr( $user_filter_name ); ?>" list="wp-audio-reader-user-log-users" class="regular-text" />
                            <datalist id="wp-audio-reader-user-log-users">
                                <?php foreach ( $user_users as $user_name ) : ?>
                                    <option value="<?php echo esc_attr( $user_name ); ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="wp-audio-reader-user-filter-event"><?php echo esc_html__( 'Action', 'wp-audio-reader' ); ?></label></th>
                        <td>
                            <select id="wp-audio-reader-user-filter-event" name="user_filter_event">
                                <option value="" <?php selected( $user_filter_event, '' ); ?>><?php echo esc_html__( 'All actions', 'wp-audio-reader' ); ?></option>
                                <?php foreach ( $user_events as $event_label ) : ?>
                                    <option value="<?php echo esc_attr( $event_label ); ?>" <?php selected( $user_filter_event, $event_label ); ?>><?php echo esc_html( $event_label ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="wp-audio-reader-user-filter-entry-type"><?php echo esc_html__( 'Type', 'wp-audio-reader' ); ?></label></th>
                        <td>
                            <select id="wp-audio-reader-user-filter-entry-type" name="user_filter_entry_type">
                                <option value="" <?php selected( $user_filter_entry_type, '' ); ?>><?php echo esc_html__( 'All log types', 'wp-audio-reader' ); ?></option>
                                <option value="playback" <?php selected( $user_filter_entry_type, 'playback' ); ?>><?php echo esc_html__( 'Playback entries only', 'wp-audio-reader' ); ?></option>
                                <option value="event" <?php selected( $user_filter_entry_type, 'event' ); ?>><?php echo esc_html__( 'Event entries only', 'wp-audio-reader' ); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="wp-audio-reader-user-filter-type"><?php echo esc_html__( 'Playback type', 'wp-audio-reader' ); ?></label></th>
                        <td>
                            <select id="wp-audio-reader-user-filter-type" name="user_filter_type">
                                <option value="" <?php selected( $user_filter_type, '' ); ?>><?php echo esc_html__( 'All playback sources', 'wp-audio-reader' ); ?></option>
                                <?php foreach ( $user_types as $type_slug ) :
                                    $label = strtoupper( $type_slug );
                                    if ( 'page' === $type_slug ) {
                                        $label = esc_html__( 'Page', 'wp-audio-reader' );
                                    } elseif ( 'tts' === $type_slug ) {
                                        $label = esc_html__( 'TTS', 'wp-audio-reader' );
                                    } elseif ( 'mp3' === $type_slug ) {
                                        $label = esc_html__( 'MP3', 'wp-audio-reader' );
                                    } elseif ( 'duration' === $type_slug ) {
                                        $label = esc_html__( 'Duration', 'wp-audio-reader' );
                                    }
                                    ?>
                                    <option value="<?php echo esc_attr( $type_slug ); ?>" <?php selected( $user_filter_type, $type_slug ); ?>><?php echo esc_html( $label ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="wp-audio-reader-user-filter-url"><?php echo esc_html__( 'Page URL contains', 'wp-audio-reader' ); ?></label></th>
                        <td>
                            <input type="text" id="wp-audio-reader-user-filter-url" name="user_filter_url" value="<?php echo esc_attr( $user_filter_url ); ?>" class="regular-text" placeholder="https://example.com/" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php echo esc_html__( 'Date range', 'wp-audio-reader' ); ?></th>
                        <td>
                            <label>
                                <span class="screen-reader-text"><?php echo esc_html__( 'Start date', 'wp-audio-reader' ); ?></span>
                                <input type="date" name="user_filter_start" value="<?php echo esc_attr( $user_filter_start ); ?>" />
                            </label>
                            <span class="wp-audio-reader-filter-separator">→</span>
                            <label>
                                <span class="screen-reader-text"><?php echo esc_html__( 'End date', 'wp-audio-reader' ); ?></span>
                                <input type="date" name="user_filter_end" value="<?php echo esc_attr( $user_filter_end ); ?>" />
                            </label>
                        </td>
                    </tr>
                </table>
                <?php submit_button( esc_html__( 'Apply filters', 'wp-audio-reader' ), 'primary', '', false ); ?>
                <a href="<?php echo esc_url( add_query_arg( array( 'page' => 'wp_audio_reader_logs', 'tab' => 'user', 'user_per_page' => $requested_user_per_page ), admin_url( 'admin.php' ) ) ); ?>" class="button"><?php echo esc_html__( 'Reset filters', 'wp-audio-reader' ); ?></a>
            </form>

            <h2><?php echo esc_html__( 'User log entries', 'wp-audio-reader' ); ?></h2>
            <?php if ( $user_pagination_links ) : ?>
                <div class="tablenav"><div class="tablenav-pages"><?php echo wp_kses_post( $user_pagination_links ); ?></div></div>
            <?php endif; ?>
            <?php if ( empty( $user_entries ) ) : ?>
                <p><?php echo esc_html__( 'No user entries found.', 'wp-audio-reader' ); ?></p>
            <?php else : ?>
                <table class="widefat striped wp-audio-reader-log-table">
                    <thead>
                        <tr>
                            <th><?php echo esc_html__( 'Timestamp', 'wp-audio-reader' ); ?></th>
                            <th><?php echo esc_html__( 'Status', 'wp-audio-reader' ); ?></th>
                            <th><?php echo esc_html__( 'Action', 'wp-audio-reader' ); ?></th>
                            <th><?php echo esc_html__( 'User / session', 'wp-audio-reader' ); ?></th>
                            <th><?php echo esc_html__( 'Page', 'wp-audio-reader' ); ?></th>
                            <th><?php echo esc_html__( 'Playback details', 'wp-audio-reader' ); ?></th>
                            <th><?php echo esc_html__( 'Notes', 'wp-audio-reader' ); ?></th>
                            <th><?php echo esc_html__( 'IP', 'wp-audio-reader' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $user_entries as $entry ) :
                            $playback = ( isset( $entry['playback'] ) && is_array( $entry['playback'] ) ) ? $entry['playback'] : array();
                            $details  = ( isset( $entry['details'] ) && is_array( $entry['details'] ) ) ? $entry['details'] : array();
                            $playback_parts = array();
                            foreach ( $playback as $key => $value ) {
                                $playback_parts[] = sprintf( '%1$s: %2$s', ucfirst( str_replace( '_', ' ', $key ) ), is_scalar( $value ) ? $value : wp_json_encode( $value ) );
                            }
                            $detail_parts = array();
                            foreach ( $details as $key => $value ) {
                                $detail_parts[] = sprintf( '%1$s: %2$s', ucfirst( str_replace( '_', ' ', $key ) ), is_scalar( $value ) ? $value : wp_json_encode( $value ) );
                            }
                            $page_info = array();
                            if ( ! empty( $entry['page']['title'] ) ) {
                                $page_info[] = esc_html( $entry['page']['title'] );
                            }
                            if ( ! empty( $entry['page']['url'] ) ) {
                                $page_info[] = sprintf(
                                    '<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
                                    esc_url( $entry['page']['url'] ),
                                    esc_html__( 'Visit', 'wp-audio-reader' )
                                );
                            }
                            if ( ! empty( $entry['page']['referrer'] ) ) {
                                $page_info[] = sprintf( '<span class="referrer">%s</span>', esc_html( $entry['page']['referrer'] ) );
                            }
                            ?>
                            <tr class="wp-audio-reader-log-row">
                                <td><?php echo esc_html( $entry['timestamp'] ?? '' ); ?></td>
                                <td><?php echo esc_html( strtoupper( $entry['level'] ?? '' ) ); ?></td>
                                <td><?php echo esc_html( $entry['event'] ?? '' ); ?></td>
                                <td>
                                    <?php
                                    $label   = $entry['user_label'] ?? '';
                                    $session = $entry['session'] ?? '';
                                    if ( $label ) {
                                        echo esc_html( $label );
                                    }
                                    if ( ! empty( $entry['user_role'] ) ) {
                                        printf( '<br><span class="role">%s</span>', esc_html( $entry['user_role'] ) );
                                    }
                                    if ( $session ) {
                                        printf( '<br><code>%s</code>', esc_html( $session ) );
                                    }
                                    ?>
                                </td>
                                <td><?php echo wp_kses_post( implode( '<br>', $page_info ) ); ?></td>
                                <td><?php echo esc_html( implode( '; ', $playback_parts ) ); ?></td>
                                <td><?php echo esc_html( implode( '; ', $detail_parts ) ); ?></td>
                                <td><?php echo esc_html( $entry['ip'] ?? '' ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php
                $user_displayed = count( $user_entries );
                if ( $user_displayed > 0 ) {
                    $range_start = ( ( $requested_user_page - 1 ) * $requested_user_per_page ) + 1;
                    $range_end   = min( $user_matched, $range_start + $user_displayed - 1 );
                    if ( $range_end < $range_start ) {
                        $range_start = 1;
                        $range_end   = $user_displayed;
                    }
                    ?>
                    <p class="description">
                        <?php
                        printf(
                            esc_html__( 'Entries %1$d–%2$d of %3$d matching actions (log contains %4$d records).', 'wp-audio-reader' ),
                            number_format_i18n( $range_start ),
                            number_format_i18n( $range_end ),
                            number_format_i18n( $user_matched ),
                            number_format_i18n( $user_total_records )
                        );
                        ?>
                    </p>
                    <?php
                }
                ?>
            <?php endif; ?>
            <?php if ( $user_pagination_links ) : ?>
                <div class="tablenav"><div class="tablenav-pages"><?php echo wp_kses_post( $user_pagination_links ); ?></div></div>
            <?php endif; ?>

            <h2><?php echo esc_html__( 'Available user log files', 'wp-audio-reader' ); ?></h2>
            <?php if ( empty( $user_files ) ) : ?>
                <p><?php echo esc_html__( 'No archived user logs yet – a new file is created every month.', 'wp-audio-reader' ); ?></p>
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
                        <?php foreach ( $user_files as $file ) :
                            $file_download = wp_nonce_url(
                                add_query_arg(
                                    array(
                                        'action' => 'wp_audio_reader_download_user_log',
                                        'log'    => rawurlencode( $file['name'] ),
                                    ),
                                    admin_url( 'admin-post.php' )
                                ),
                                'wp_audio_reader_download_user_log_' . $file['name']
                            );
                            $file_delete = wp_nonce_url(
                                add_query_arg(
                                    array(
                                        'action' => 'wp_audio_reader_delete_user_log',
                                        'log'    => rawurlencode( $file['name'] ),
                                    ),
                                    admin_url( 'admin-post.php' )
                                ),
                                'wp_audio_reader_delete_user_log_' . $file['name']
                            );
                            ?>
                            <tr<?php if ( $user_selected_file === $file['name'] ) : ?> class="current"<?php endif; ?>>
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

        <?php else : ?>
            <?php
            $settings   = wp_audio_reader_get_log_settings();
            $status     = wp_audio_reader_prepare_log_status( $settings );
            $log_files  = wp_audio_reader_get_log_files( $settings );
            $requested_file = isset( $_GET['log_file'] ) ? sanitize_text_field( wp_unslash( $_GET['log_file'] ) ) : '';

            $available_names = array_map(
                function ( $file ) {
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
            $filter_event   = isset( $_GET['filter_event'] ) ? sanitize_text_field( wp_unslash( $_GET['filter_event'] ) ) : '';
            $filter_status  = isset( $_GET['filter_status'] ) ? sanitize_key( wp_unslash( $_GET['filter_status'] ) ) : '';
            $filter_keyword = isset( $_GET['filter_keyword'] ) ? sanitize_text_field( wp_unslash( $_GET['filter_keyword'] ) ) : '';

            $filter_start = isset( $_GET['filter_start'] ) ? preg_replace( '/[^0-9\-]/', '', wp_unslash( $_GET['filter_start'] ) ) : '';
            if ( $filter_start && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $filter_start ) ) {
                $filter_start = '';
            }

            $filter_end = isset( $_GET['filter_end'] ) ? preg_replace( '/[^0-9\-]/', '', wp_unslash( $_GET['filter_end'] ) ) : '';
            if ( $filter_end && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $filter_end ) ) {
                $filter_end = '';
            }

            $admin_per_page_options = array( 10, 25, 50, 100, 500, 1000 );
            $requested_admin_per_page = isset( $_GET['admin_per_page'] ) ? intval( $_GET['admin_per_page'] ) : 10;
            if ( ! in_array( $requested_admin_per_page, $admin_per_page_options, true ) ) {
                $requested_admin_per_page = 10;
            }

            $requested_admin_page = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;

            $entries_result = wp_audio_reader_query_log_entries(
                array(
                    'file'       => $selected_file,
                    'per_page'   => $requested_admin_per_page,
                    'page'       => $requested_admin_page,
                    'user'       => $filter_user,
                    'event'      => $filter_event,
                    'status'     => $filter_status,
                    'keyword'    => $filter_keyword,
                    'start_date' => $filter_start,
                    'end_date'   => $filter_end,
                ),
                $settings
            );

            $entries         = $entries_result['entries'];
            $available_users = $entries_result['users'];
            sort( $available_users, SORT_NATURAL | SORT_FLAG_CASE );
            $available_events = isset( $entries_result['events'] ) ? (array) $entries_result['events'] : array();
            sort( $available_events, SORT_NATURAL | SORT_FLAG_CASE );
            $available_statuses = isset( $entries_result['statuses'] ) ? (array) $entries_result['statuses'] : array();
            sort( $available_statuses, SORT_NATURAL | SORT_FLAG_CASE );
            $matched        = intval( $entries_result['matched'] );
            $total_entries  = intval( $entries_result['total'] ?? $matched );
            if ( $total_entries > 0 && $matched <= 0 ) {
                $matched = $total_entries;
            }

            $total_admin_pages = $requested_admin_per_page > 0 ? (int) ceil( max( 0, $matched ) / $requested_admin_per_page ) : 1;
            if ( $total_admin_pages < 1 ) {
                $total_admin_pages = 1;
            }

            if ( $requested_admin_page > $total_admin_pages ) {
                $requested_admin_page = $total_admin_pages;
                $entries_result = wp_audio_reader_query_log_entries(
                    array(
                        'file'       => $selected_file,
                        'per_page'   => $requested_admin_per_page,
                        'page'       => $requested_admin_page,
                        'user'       => $filter_user,
                        'event'      => $filter_event,
                        'status'     => $filter_status,
                        'keyword'    => $filter_keyword,
                        'start_date' => $filter_start,
                        'end_date'   => $filter_end,
                    ),
                    $settings
                );
                $entries         = $entries_result['entries'];
                $available_users = $entries_result['users'];
                sort( $available_users, SORT_NATURAL | SORT_FLAG_CASE );
                $available_events = isset( $entries_result['events'] ) ? (array) $entries_result['events'] : array();
                sort( $available_events, SORT_NATURAL | SORT_FLAG_CASE );
                $available_statuses = isset( $entries_result['statuses'] ) ? (array) $entries_result['statuses'] : array();
                sort( $available_statuses, SORT_NATURAL | SORT_FLAG_CASE );
                $matched        = intval( $entries_result['matched'] );
                $total_entries  = intval( $entries_result['total'] ?? $matched );
                if ( $total_entries > 0 && $matched <= 0 ) {
                    $matched = $total_entries;
                }
            }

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

            $filter_action = $base_url;

            $admin_pagination_args = array(
                'page'            => 'wp_audio_reader_logs',
                'log_file'        => $selected_file,
                'filter_user'     => $filter_user,
                'filter_event'    => $filter_event,
                'filter_status'   => $filter_status,
                'filter_keyword'  => $filter_keyword,
                'filter_start'    => $filter_start,
                'filter_end'      => $filter_end,
                'admin_per_page'  => $requested_admin_per_page,
            );

            $admin_pagination_args = array_filter(
                $admin_pagination_args,
                function ( $value ) {
                    return ! ( null === $value || '' === $value );
                }
            );

            $admin_pagination_links = '';
            if ( $total_admin_pages > 1 ) {
                $admin_pagination_links = paginate_links(
                    array(
                        'base'      => add_query_arg( array_merge( $admin_pagination_args, array( 'paged' => '%#%' ) ), admin_url( 'admin.php' ) ),
                        'format'    => '',
                        'current'   => $requested_admin_page,
                        'total'     => $total_admin_pages,
                        'add_args'  => false,
                        'prev_text' => '&laquo;',
                        'next_text' => '&raquo;',
                    )
                );
            }
            ?>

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
                            <p class="description"><?php echo esc_html__( 'Absolute directory inside wp-content/uploads or the plugin folder. Direct access is allowed for auditing.', 'wp-audio-reader' ); ?></p>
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

            <?php if ( ! empty( $status['over_limit'] ) ) : ?>
                <div class="notice notice-error"><p><?php echo esc_html__( '⚠ Log file exceeds maximum size. Please download or clear.', 'wp-audio-reader' ); ?></p></div>
            <?php endif; ?>

            <h2><?php echo esc_html__( 'Log status', 'wp-audio-reader' ); ?></h2>
            <table class="widefat striped">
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
                <input type="hidden" name="paged" value="1" />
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
                        <th scope="row"><label for="wp-audio-reader-admin-per-page"><?php echo esc_html__( 'Entries per page', 'wp-audio-reader' ); ?></label></th>
                        <td>
                            <select id="wp-audio-reader-admin-per-page" name="admin_per_page">
                                <?php foreach ( $admin_per_page_options as $option ) : ?>
                                    <option value="<?php echo esc_attr( $option ); ?>" <?php selected( $requested_admin_per_page, $option ); ?>><?php echo esc_html( number_format_i18n( $option ) ); ?></option>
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
                        <th scope="row"><label for="wp-audio-reader-filter-event"><?php echo esc_html__( 'Action', 'wp-audio-reader' ); ?></label></th>
                        <td>
                            <select id="wp-audio-reader-filter-event" name="filter_event">
                                <option value="" <?php selected( $filter_event, '' ); ?>><?php echo esc_html__( 'All actions', 'wp-audio-reader' ); ?></option>
                                <?php foreach ( $available_events as $event_name ) : ?>
                                    <option value="<?php echo esc_attr( $event_name ); ?>" <?php selected( $filter_event, $event_name ); ?>><?php echo esc_html( $event_name ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="wp-audio-reader-filter-status"><?php echo esc_html__( 'Status', 'wp-audio-reader' ); ?></label></th>
                        <td>
                            <select id="wp-audio-reader-filter-status" name="filter_status">
                                <option value="" <?php selected( $filter_status, '' ); ?>><?php echo esc_html__( 'All statuses', 'wp-audio-reader' ); ?></option>
                                <?php foreach ( $available_statuses as $status_name ) :
                                    $status_value = sanitize_key( $status_name );
                                    $status_label = ucfirst( $status_value );
                                    ?>
                                    <option value="<?php echo esc_attr( $status_value ); ?>" <?php selected( $filter_status, $status_value ); ?>><?php echo esc_html( $status_label ); ?></option>
                                <?php endforeach; ?>
                            </select>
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
                <a href="<?php echo esc_url( add_query_arg( array( 'page' => 'wp_audio_reader_logs', 'admin_per_page' => $requested_admin_per_page ), admin_url( 'admin.php' ) ) ); ?>" class="button"><?php echo esc_html__( 'Reset filters', 'wp-audio-reader' ); ?></a>
            </form>

            <h2><?php echo esc_html__( 'Log entries', 'wp-audio-reader' ); ?></h2>
            <?php
            $current_start = 0;
            $current_end   = 0;
            if ( $matched > 0 && ! empty( $entries ) ) {
                $current_start = ( ( $requested_admin_page - 1 ) * $requested_admin_per_page ) + 1;
                $current_end   = $current_start + count( $entries ) - 1;
                if ( $current_end > $matched ) {
                    $current_end = $matched;
                }
            }
            ?>
            <?php if ( $matched > 0 && $current_start > 0 && $current_end >= $current_start ) : ?>
                <p class="wp-audio-reader-log-summary">
                    <?php
                    printf(
                        esc_html__( 'Displaying %1$s–%2$s of %3$s log entries (page %4$s of %5$s).', 'wp-audio-reader' ),
                        esc_html( number_format_i18n( $current_start ) ),
                        esc_html( number_format_i18n( $current_end ) ),
                        esc_html( number_format_i18n( $matched ) ),
                        esc_html( number_format_i18n( $requested_admin_page ) ),
                        esc_html( number_format_i18n( $total_admin_pages ) )
                    );
                    ?>
                </p>
            <?php endif; ?>
            <?php if ( $admin_pagination_links ) : ?>
                <div class="tablenav"><div class="tablenav-pages"><?php echo wp_kses_post( $admin_pagination_links ); ?></div></div>
            <?php endif; ?>
            <?php if ( empty( $entries ) ) : ?>
                <p><?php echo esc_html__( 'No entries found.', 'wp-audio-reader' ); ?></p>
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
                            <th><?php echo esc_html__( 'Role', 'wp-audio-reader' ); ?></th>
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
                                <td>
                                    <?php
                                    $context_value = $entry['context'];
                                    if ( function_exists( 'wp_audio_reader_get_settings_context_label' ) ) {
                                        $label = wp_audio_reader_get_settings_context_label( $context_value );
                                        if ( is_string( $label ) && $label !== $context_value && '' !== $label ) {
                                            $context_value = sprintf( '%1$s (%2$s)', $context_value, $label );
                                        }
                                    }
                                    echo esc_html( $context_value );
                                    ?>
                                </td>
                                <td><?php echo esc_html( $entry['field'] ); ?></td>
                                <td><?php echo esc_html( $entry['change'] ); ?></td>
                                <td><?php echo esc_html( $entry['role'] ?? '' ); ?></td>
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
            <?php if ( $admin_pagination_links ) : ?>
                <div class="tablenav"><div class="tablenav-pages"><?php echo wp_kses_post( $admin_pagination_links ); ?></div></div>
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
        <?php endif; ?>
    </div>
    <?php
}
