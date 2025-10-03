<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function wp_audio_reader_register_logs_settings() {
    register_setting(
        'wp_audio_reader_logs_group',
        'wp_audio_reader_logs',
        array(
            'type'              => 'array',
            'sanitize_callback' => 'wp_audio_reader_sanitize_logs_settings',
        )
    );
}
add_action( 'admin_init', 'wp_audio_reader_register_logs_settings' );

function wp_audio_reader_sanitize_logs_settings( $input ) {
    $defaults = wp_audio_reader_get_logging_settings();
    $current  = get_option( 'wp_audio_reader_logs', array() );
    $current  = wp_parse_args( $current, $defaults );
    $output   = $current;

    if ( isset( $input['path'] ) ) {
        $raw_path = trim( wp_unslash( $input['path'] ) );
        if ( '' === $raw_path ) {
            $output['path'] = '';
        } else {
            $validated = wp_audio_reader_validate_logs_path( $raw_path );
            if ( false === $validated ) {
                add_settings_error(
                    'wp_audio_reader_logs',
                    'invalid_path',
                    esc_html__( 'The provided logs directory is not valid or cannot be written. Using the default uploads directory instead.', 'wp-audio-reader' ),
                    'error'
                );
                $output['path'] = wp_audio_reader_get_default_logs_dir();
            } else {
                $output['path'] = $validated;
            }
        }
    }

    if ( isset( $input['retention_months'] ) ) {
        $value = absint( $input['retention_months'] );
        if ( $value < 1 ) {
            $value = 1;
        }
        if ( $value > 120 ) {
            $value = 120;
        }
        $output['retention_months'] = $value;
    }

    if ( isset( $input['max_file_size'] ) ) {
        $raw   = str_replace( ',', '.', wp_unslash( $input['max_file_size'] ) );
        $float = floatval( $raw );
        if ( $float < 0.5 ) {
            $float = 0.5;
        }
        $bytes = (int) round( $float * 1024 * 1024 );
        $output['max_file_size'] = max( 1048576, $bytes );
    }

    $output['anonymize_ips'] = ! empty( $input['anonymize_ips'] );
    $output['size_alert_email'] = ! empty( $input['size_alert_email'] );

    if ( isset( $input['debug_level'] ) ) {
        $level  = strtoupper( sanitize_text_field( wp_unslash( $input['debug_level'] ) ) );
        $levels = wp_audio_reader_get_log_levels();
        if ( isset( $levels[ $level ] ) ) {
            $output['debug_level'] = $level;
        } else {
            add_settings_error(
                'wp_audio_reader_logs',
                'invalid_level',
                esc_html__( 'Invalid log level selected. Falling back to INFO.', 'wp-audio-reader' ),
                'error'
            );
            $output['debug_level'] = 'INFO';
        }
    }

    if ( isset( $input['alert_emails'] ) ) {
        $raw    = wp_unslash( $input['alert_emails'] );
        $parts  = preg_split( '/[\s,;]+/', $raw );
        $valid  = array();
        $failed = false;

        foreach ( $parts as $email ) {
            $email = sanitize_email( trim( $email ) );
            if ( '' === $email ) {
                continue;
            }
            if ( is_email( $email ) ) {
                $valid[] = $email;
            } else {
                $failed = true;
            }
        }

        if ( $failed ) {
            add_settings_error(
                'wp_audio_reader_logs',
                'invalid_emails',
                esc_html__( 'Some alert email addresses were invalid and have been ignored.', 'wp-audio-reader' ),
                'warning'
            );
        }

        $output['alert_emails'] = array_values( array_unique( $valid ) );
    }

    if ( isset( $input['alert_rate_limit'] ) ) {
        $rate = absint( $input['alert_rate_limit'] );
        $output['alert_rate_limit'] = $rate;
    }

    if ( isset( $input['strip_sensitive_keys'] ) ) {
        $raw   = wp_unslash( $input['strip_sensitive_keys'] );
        $parts = preg_split( '/[\s,]+/', $raw );
        $keys  = array();

        foreach ( $parts as $key ) {
            $sanitized = sanitize_key( $key );
            if ( '' !== $sanitized ) {
                $keys[] = $sanitized;
            }
        }

        $output['strip_sensitive_keys'] = array_values( array_unique( $keys ) );
    }

    wp_audio_reader_reset_logs_dir_cache();

    return $output;
}

function wp_audio_reader_render_logs_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to access this page.', 'wp-audio-reader' ) );
    }

    $settings            = wp_audio_reader_get_logging_settings();
    $dir_info            = wp_audio_reader_get_logs_dir();
    $dir_path            = $dir_info['path'];
    $alert_emails_value  = implode( "\n", $settings['alert_emails'] );
    $strip_keys_value    = implode( "\n", $settings['strip_sensitive_keys'] );
    $path_error          = get_transient( 'wp_audio_reader_logs_path_error' );
    if ( $path_error ) {
        echo '<div class="notice notice-error"><p>' . esc_html( $path_error ) . '</p></div>';
        delete_transient( 'wp_audio_reader_logs_path_error' );
    }

    $notice = get_transient( 'wp_audio_reader_logs_notice' );
    if ( $notice ) {
        $class = 'notice-info';
        if ( isset( $notice['type'] ) ) {
            if ( 'success' === $notice['type'] ) {
                $class = 'notice-success';
            } elseif ( 'error' === $notice['type'] ) {
                $class = 'notice-error';
            } elseif ( 'warning' === $notice['type'] ) {
                $class = 'notice-warning';
            }
        }
        echo '<div class="notice ' . esc_attr( $class ) . '"><p>' . esc_html( $notice['message'] ) . '</p></div>';
        delete_transient( 'wp_audio_reader_logs_notice' );
    }

    $size_notices = wp_audio_reader_get_log_size_notices();
    if ( ! empty( $size_notices ) ) {
        foreach ( $size_notices as $entry ) {
            $stream_label = 'admin' === ( $entry['stream'] ?? '' )
                ? __( 'Admin log', 'wp-audio-reader' )
                : __( 'User log', 'wp-audio-reader' );
            $size_mb  = isset( $entry['size'] ) ? number_format_i18n( (int) $entry['size'] / 1048576, 2 ) : '0';
            $limit_mb = isset( $entry['limit'] ) ? number_format_i18n( (int) $entry['limit'] / 1048576, 2 ) : '0';
            $month    = isset( $entry['month'] ) ? $entry['month'] : '';
            $message  = sprintf(
                /* translators: 1: log stream label, 2: month, 3: file size, 4: limit */
                __( '%1$s (%2$s) exceeded the size limit: %3$s MB / %4$s MB. Rotate or download the file to clear this warning.', 'wp-audio-reader' ),
                $stream_label,
                $month ? wp_date( 'F Y', strtotime( $month . '-01' ) ) : __( 'Current month', 'wp-audio-reader' ),
                $size_mb,
                $limit_mb
            );
            echo '<div class="notice notice-error"><p>' . esc_html( $message ) . '</p></div>';
        }
    }

    settings_errors( 'wp_audio_reader_logs' );

    $stream       = isset( $_GET['stream'] ) ? sanitize_key( wp_unslash( $_GET['stream'] ) ) : 'admin';
    $allowed_logs = array( 'admin', 'user' );
    if ( ! in_array( $stream, $allowed_logs, true ) ) {
        $stream = 'admin';
    }

    $level_filter = isset( $_GET['level'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_GET['level'] ) ) ) : 'ALL';
    $levels       = array_merge( array( 'ALL' => __( 'All levels', 'wp-audio-reader' ) ), wp_audio_reader_get_log_levels_labels() );
    if ( ! isset( $levels[ $level_filter ] ) ) {
        $level_filter = 'ALL';
    }

    $months_map    = wp_audio_reader_get_available_log_months();
    $requested     = isset( $_GET['month'] ) ? sanitize_text_field( wp_unslash( $_GET['month'] ) ) : '';
    $stream_months = isset( $months_map[ $stream ] ) ? $months_map[ $stream ] : array();
    $month         = $requested;

    if ( empty( $month ) || ! isset( $stream_months[ $month ] ) ) {
        $first_month = '';
        if ( ! empty( $stream_months ) ) {
            $keys        = array_keys( $stream_months );
            $first_month = reset( $keys );
        }
        $month = $first_month ? $first_month : '';
    }

    $entries            = array();
    $current_log_option = $month ? $stream . '|' . $month : '';
    if ( ! empty( $month ) ) {
        $entries = wp_audio_reader_read_log_entries( $stream, $month, $level_filter, 500 );
    }

    $download_url = wp_nonce_url(
        add_query_arg(
            array(
                'action' => 'wp_audio_reader_logs_download',
                'stream' => $stream,
                'month'  => $month,
            ),
            admin_url( 'admin-post.php' )
        ),
        'wp_audio_reader_logs_download'
    );
    ?>
    <div class="wrap">
        <h1><?php echo esc_html__( 'Logs', 'wp-audio-reader' ); ?></h1>

        <h2 class="title"><?php echo esc_html__( 'Settings', 'wp-audio-reader' ); ?></h2>
        <form method="post" action="options.php" class="wp-audio-reader-logs-settings">
            <?php settings_fields( 'wp_audio_reader_logs_group' ); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="wp-audio-reader-logs-path"><?php echo esc_html__( 'Logs directory', 'wp-audio-reader' ); ?></label></th>
                    <td>
                        <input type="text" id="wp-audio-reader-logs-path" name="wp_audio_reader_logs[path]" value="<?php echo esc_attr( $settings['path'] ); ?>" class="regular-text" />
                        <p class="description"><?php echo esc_html__( 'Absolute path or an uploads subdirectory for storing log files. Leave empty to use the default uploads location.', 'wp-audio-reader' ); ?></p>
                        <p><strong><?php echo esc_html__( 'Effective path:', 'wp-audio-reader' ); ?></strong> <?php echo esc_html( $dir_path ); ?></p>
                        <?php if ( ! empty( $dir_info['fallback'] ) ) : ?>
                            <p class="description" style="color:#d63638;">
                                <?php echo esc_html__( 'The configured directory was not usable. The default uploads path is used instead.', 'wp-audio-reader' ); ?>
                            </p>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="wp-audio-reader-logs-retention"><?php echo esc_html__( 'Retention (months)', 'wp-audio-reader' ); ?></label></th>
                    <td>
                        <input type="number" id="wp-audio-reader-logs-retention" name="wp_audio_reader_logs[retention_months]" min="1" max="120" value="<?php echo esc_attr( $settings['retention_months'] ); ?>" />
                        <p class="description"><?php echo esc_html__( 'Automatically remove log files older than the selected number of months.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="wp-audio-reader-logs-size"><?php echo esc_html__( 'Max file size (MB)', 'wp-audio-reader' ); ?></label></th>
                    <td>
                        <input type="number" step="0.1" min="0.5" id="wp-audio-reader-logs-size" name="wp_audio_reader_logs[max_file_size]" value="<?php echo esc_attr( round( $settings['max_file_size'] / 1048576, 2 ) ); ?>" />
                        <p class="description"><?php echo esc_html__( 'When a log file exceeds this size, it will rotate into a new file.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__( 'Anonymize IP addresses', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="wp_audio_reader_logs[anonymize_ips]" value="1" <?php checked( ! empty( $settings['anonymize_ips'] ) ); ?> />
                            <?php echo esc_html__( 'Mask visitor IP addresses in stored log entries.', 'wp-audio-reader' ); ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__( 'Email warnings for oversize logs', 'wp-audio-reader' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="wp_audio_reader_logs[size_alert_email]" value="1" <?php checked( ! empty( $settings['size_alert_email'] ) ); ?> />
                            <?php echo esc_html__( 'Notify the site administrator when a log file stays above the configured size limit.', 'wp-audio-reader' ); ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="wp-audio-reader-strip-keys"><?php echo esc_html__( 'Redacted query parameters', 'wp-audio-reader' ); ?></label></th>
                    <td>
                        <textarea id="wp-audio-reader-strip-keys" name="wp_audio_reader_logs[strip_sensitive_keys]" rows="2" class="large-text"><?php echo esc_textarea( $strip_keys_value ); ?></textarea>
                        <p class="description"><?php echo esc_html__( 'Enter query parameter names to mask in log entries (e.g. token, key, password).', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="wp-audio-reader-logs-level"><?php echo esc_html__( 'Debug level', 'wp-audio-reader' ); ?></label></th>
                    <td>
                        <select id="wp-audio-reader-logs-level" name="wp_audio_reader_logs[debug_level]">
                            <?php foreach ( wp_audio_reader_get_log_levels_labels() as $key => $label ) : ?>
                                <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $settings['debug_level'], $key ); ?>><?php echo esc_html( $label ); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php echo esc_html__( 'Choose the minimum severity that will be recorded. Lower levels include all higher severities.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="wp-audio-reader-alert-emails"><?php echo esc_html__( 'Alert email recipients', 'wp-audio-reader' ); ?></label></th>
                    <td>
                        <textarea id="wp-audio-reader-alert-emails" name="wp_audio_reader_logs[alert_emails]" rows="3" class="large-text"><?php echo esc_textarea( $alert_emails_value ); ?></textarea>
                        <p class="description"><?php echo esc_html__( 'Separate multiple email addresses with commas or new lines. Leave empty to use the site admin email.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="wp-audio-reader-alert-rate"><?php echo esc_html__( 'Alert rate limit (per hour)', 'wp-audio-reader' ); ?></label></th>
                    <td>
                        <input type="number" min="0" id="wp-audio-reader-alert-rate" name="wp_audio_reader_logs[alert_rate_limit]" value="<?php echo esc_attr( $settings['alert_rate_limit'] ); ?>" />
                        <p class="description"><?php echo esc_html__( 'Maximum number of security alert emails sent within one hour. Set to 0 to disable email alerts.', 'wp-audio-reader' ); ?></p>
                    </td>
                </tr>
            </table>
            <?php submit_button( esc_html__( 'Save settings', 'wp-audio-reader' ) ); ?>
        </form>

        <h2 class="title"><?php echo esc_html__( 'Controls', 'wp-audio-reader' ); ?></h2>
        <div class="wp-audio-reader-log-controls">
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:8px;">
                <?php wp_nonce_field( 'wp_audio_reader_logs_action', 'wp_audio_reader_logs_nonce' ); ?>
                <input type="hidden" name="action" value="wp_audio_reader_logs_action" />
                <input type="hidden" name="log_action" value="rotate" />
                <?php submit_button( esc_html__( 'Rotate now', 'wp-audio-reader' ), 'secondary', 'submit', false ); ?>
            </form>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:8px;">
                <?php wp_nonce_field( 'wp_audio_reader_logs_action', 'wp_audio_reader_logs_nonce' ); ?>
                <input type="hidden" name="action" value="wp_audio_reader_logs_action" />
                <input type="hidden" name="log_action" value="clean" />
                <?php submit_button( esc_html__( 'Clean old logs', 'wp-audio-reader' ), 'secondary', 'submit', false ); ?>
            </form>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:8px;">
                <?php wp_nonce_field( 'wp_audio_reader_logs_action', 'wp_audio_reader_logs_nonce' ); ?>
                <input type="hidden" name="action" value="wp_audio_reader_logs_action" />
                <input type="hidden" name="log_action" value="test_email" />
                <?php submit_button( esc_html__( 'Test email alert', 'wp-audio-reader' ), 'secondary', 'submit', false ); ?>
            </form>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:8px;">
                <?php wp_nonce_field( 'wp_audio_reader_logs_action', 'wp_audio_reader_logs_nonce' ); ?>
                <input type="hidden" name="action" value="wp_audio_reader_logs_action" />
                <input type="hidden" name="log_action" value="download" />
                <label class="screen-reader-text" for="wp-audio-reader-control-download-file"><?php echo esc_html__( 'Log file', 'wp-audio-reader' ); ?></label>
                <select name="log_file" id="wp-audio-reader-control-download-file">
                    <?php echo wp_audio_reader_render_log_file_options( $months_map, $current_log_option ); ?>
                </select>
                <?php submit_button( esc_html__( 'Download logs', 'wp-audio-reader' ), 'secondary', 'submit', false ); ?>
            </form>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;">
                <?php wp_nonce_field( 'wp_audio_reader_logs_action', 'wp_audio_reader_logs_nonce' ); ?>
                <input type="hidden" name="action" value="wp_audio_reader_logs_action" />
                <input type="hidden" name="log_action" value="delete" />
                <label class="screen-reader-text" for="wp-audio-reader-control-delete-file"><?php echo esc_html__( 'Log file', 'wp-audio-reader' ); ?></label>
                <select name="log_file" id="wp-audio-reader-control-delete-file">
                    <?php echo wp_audio_reader_render_log_file_options( $months_map, $current_log_option ); ?>
                </select>
                <?php submit_button( esc_html__( 'Delete logs', 'wp-audio-reader' ), 'delete', 'submit', false, array( 'onclick' => "return confirm('" . esc_js( __( 'Are you sure you want to delete the selected log file?', 'wp-audio-reader' ) ) . "');" ) ); ?>
            </form>
        </div>

        <h2 class="title"><?php echo esc_html__( 'Log viewer', 'wp-audio-reader' ); ?></h2>
        <form method="get" action="" class="wp-audio-reader-log-filter">
            <input type="hidden" name="page" value="wp_audio_reader_logs" />
            <label for="wp-audio-reader-log-stream"><?php echo esc_html__( 'Stream', 'wp-audio-reader' ); ?></label>
            <select id="wp-audio-reader-log-stream" name="stream">
                <?php foreach ( $allowed_logs as $option ) : ?>
                    <option value="<?php echo esc_attr( $option ); ?>" <?php selected( $stream, $option ); ?>><?php echo esc_html( ucfirst( $option ) ); ?></option>
                <?php endforeach; ?>
            </select>
            <label for="wp-audio-reader-log-month"><?php echo esc_html__( 'Month', 'wp-audio-reader' ); ?></label>
            <select id="wp-audio-reader-log-month" name="month">
                <?php echo wp_audio_reader_render_month_options( $months_map, $stream, $month ); ?>
            </select>
            <label for="wp-audio-reader-log-level"><?php echo esc_html__( 'Level', 'wp-audio-reader' ); ?></label>
            <select id="wp-audio-reader-log-level" name="level">
                <?php foreach ( $levels as $key => $label ) : ?>
                    <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $level_filter, $key ); ?>><?php echo esc_html( $label ); ?></option>
                <?php endforeach; ?>
            </select>
            <?php submit_button( esc_html__( 'Filter', 'wp-audio-reader' ), 'secondary', 'submit', false ); ?>
            <?php if ( ! empty( $month ) ) : ?>
                <a href="<?php echo esc_url( $download_url ); ?>" class="button button-primary" style="margin-left:8px;">
                    <?php echo esc_html__( 'Download full log', 'wp-audio-reader' ); ?>
                </a>
            <?php endif; ?>
        </form>

        <?php if ( empty( $entries ) ) : ?>
            <p><?php echo esc_html__( 'No log entries found for the selected criteria.', 'wp-audio-reader' ); ?></p>
        <?php else : ?>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th><?php echo esc_html__( 'Timestamp', 'wp-audio-reader' ); ?></th>
                        <th><?php echo esc_html__( 'Level', 'wp-audio-reader' ); ?></th>
                        <th><?php echo esc_html__( 'Message', 'wp-audio-reader' ); ?></th>
                        <th><?php echo esc_html__( 'Meta', 'wp-audio-reader' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $entries as $entry ) : ?>
                        <tr>
                            <td><?php echo esc_html( $entry['timestamp'] ?? '' ); ?></td>
                            <td><span class="wp-audio-reader-log-level wp-audio-reader-log-level-<?php echo esc_attr( strtolower( $entry['level'] ?? 'info' ) ); ?>"><?php echo esc_html( $entry['level'] ?? '' ); ?></span></td>
                            <td><?php echo esc_html( $entry['message'] ?? '' ); ?></td>
                            <td>
                                <details>
                                    <summary><?php echo esc_html__( 'View', 'wp-audio-reader' ); ?></summary>
                                    <pre><?php echo esc_html( wp_audio_reader_format_log_meta( $entry['meta'] ?? array() ) ); ?></pre>
                                </details>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <?php
}

function wp_audio_reader_render_month_options( $months_map, $stream, $selected = '' ) {
    $output = '';
    if ( isset( $months_map[ $stream ] ) ) {
        foreach ( $months_map[ $stream ] as $month => $files ) {
            $label  = wp_date( 'F Y', strtotime( $month . '-01' ) );
            $output .= sprintf(
                '<option value="%1$s" %2$s>%3$s</option>',
                esc_attr( $month ),
                selected( $selected, $month, false ),
                esc_html( $label )
            );
        }
    }
    return $output;
}

function wp_audio_reader_render_log_file_options( $months_map, $selected = '' ) {
    $output = '';
    foreach ( $months_map as $stream => $months ) {
        if ( empty( $months ) ) {
            continue;
        }
        $label = 'admin' === $stream ? __( 'Admin log', 'wp-audio-reader' ) : __( 'User log', 'wp-audio-reader' );
        $output .= '<optgroup label="' . esc_attr( $label ) . '">';
        foreach ( $months as $month => $files ) {
            $option_value = $stream . '|' . $month;
            $option_label = $label . ' – ' . wp_date( 'F Y', strtotime( $month . '-01' ) );
            $output      .= sprintf(
                '<option value="%1$s" %2$s>%3$s</option>',
                esc_attr( $option_value ),
                selected( $selected, $option_value, false ),
                esc_html( $option_label )
            );
        }
        $output .= '</optgroup>';
    }

    if ( '' === $output ) {
        $output = '<option value="">' . esc_html__( 'No log files available', 'wp-audio-reader' ) . '</option>';
    }

    return $output;
}

function wp_audio_reader_get_log_levels_labels() {
    return array(
        'OFF'   => __( 'Off', 'wp-audio-reader' ),
        'ERROR' => __( 'Error', 'wp-audio-reader' ),
        'WARN'  => __( 'Warning', 'wp-audio-reader' ),
        'INFO'  => __( 'Info', 'wp-audio-reader' ),
        'DEBUG' => __( 'Debug', 'wp-audio-reader' ),
    );
}

function wp_audio_reader_parse_plain_log_line( $line ) {
    $pattern = '/^(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}) \| ([^|]+) \| ([^|]+) \| event=([^|]+) \| player=([^|]+)(?: \| value=([^|]+))?(?: \| client_ts=([^|]+))?$/';

    if ( ! preg_match( $pattern, $line, $matches ) ) {
        return null;
    }

    $timestamp = $matches[1];
    $ip        = trim( $matches[2] );
    $role      = trim( $matches[3] );
    $event     = trim( $matches[4] );
    $player    = trim( $matches[5] );
    $value     = isset( $matches[6] ) ? trim( $matches[6] ) : '';
    $client_ts = isset( $matches[7] ) ? trim( $matches[7] ) : '';

    $meta = array(
        'ip'     => $ip,
        'role'   => $role,
        'event'  => $event,
        'player' => $player,
    );

    if ( '' !== $value ) {
        $meta['value'] = $value;
    }

    if ( '' !== $client_ts ) {
        $meta['client_ts'] = $client_ts;
    }

    return array(
        'timestamp' => $timestamp,
        'level'     => 'INFO',
        'message'   => sprintf( __( 'User event: %s', 'wp-audio-reader' ), $event ),
        'meta'      => $meta,
    );
}

function wp_audio_reader_read_log_entries( $stream, $month, $level_filter = 'ALL', $limit = 500 ) {
    $months_map = wp_audio_reader_get_available_log_months();
    if ( ! isset( $months_map[ $stream ] ) || ! isset( $months_map[ $stream ][ $month ] ) ) {
        return array();
    }

    $files = $months_map[ $stream ][ $month ];
    natsort( $files );
    $files = array_values( $files );

    $filesystem = wp_audio_reader_get_filesystem();
    if ( ! $filesystem ) {
        return array();
    }

    $levels_map = wp_audio_reader_get_log_levels();
    $threshold  = null;
    $level_key  = strtoupper( $level_filter );
    if ( 'ALL' !== $level_key && isset( $levels_map[ $level_key ] ) ) {
        $threshold = $levels_map[ $level_key ];
    }

    $entries = array();

    for ( $index = count( $files ) - 1; $index >= 0; $index-- ) {
        $file = $files[ $index ];
        $data = $filesystem->get_contents( $file );
        if ( empty( $data ) ) {
            continue;
        }

        $lines = preg_split( '/\r?\n/', trim( $data ) );
        if ( empty( $lines ) ) {
            continue;
        }

        for ( $i = count( $lines ) - 1; $i >= 0; $i-- ) {
            $line = trim( $lines[ $i ] );
            if ( '' === $line ) {
                continue;
            }

            $decoded = json_decode( $line, true );
            if ( ! is_array( $decoded ) ) {
                $decoded = wp_audio_reader_parse_plain_log_line( $line );
                if ( ! is_array( $decoded ) ) {
                    continue;
                }
            }

            $entry_level = strtoupper( $decoded['level'] ?? '' );
            if ( null !== $threshold ) {
                $entry_value = isset( $levels_map[ $entry_level ] ) ? $levels_map[ $entry_level ] : null;
                if ( null === $entry_value || $entry_value > $threshold ) {
                    continue;
                }
            }

            $entries[] = $decoded;

            if ( count( $entries ) >= $limit ) {
                break 2;
            }
        }
    }

    return array_reverse( $entries );
}

function wp_audio_reader_format_log_meta( $meta ) {
    if ( empty( $meta ) ) {
        return __( '(no metadata)', 'wp-audio-reader' );
    }

    if ( ! is_array( $meta ) ) {
        return (string) $meta;
    }

    $encoded = wp_json_encode( $meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
    if ( $encoded ) {
        return $encoded;
    }

    return print_r( $meta, true );
}

function wp_audio_reader_add_logs_notice( $message, $type = 'info' ) {
    set_transient(
        'wp_audio_reader_logs_notice',
        array(
            'message' => $message,
            'type'    => $type,
        ),
        MINUTE_IN_SECONDS
    );
}

function wp_audio_reader_handle_logs_action() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to perform this action.', 'wp-audio-reader' ) );
    }

    check_admin_referer( 'wp_audio_reader_logs_action', 'wp_audio_reader_logs_nonce' );

    $action    = isset( $_POST['log_action'] ) ? sanitize_key( wp_unslash( $_POST['log_action'] ) ) : '';
    $log_file  = isset( $_POST['log_file'] ) ? sanitize_text_field( wp_unslash( $_POST['log_file'] ) ) : '';
    $stream    = 'admin';
    $month     = '';
    if ( false !== strpos( $log_file, '|' ) ) {
        list( $maybe_stream, $maybe_month ) = array_map( 'trim', explode( '|', $log_file, 2 ) );
        if ( in_array( $maybe_stream, array( 'admin', 'user' ), true ) ) {
            $stream = $maybe_stream;
        }
        if ( preg_match( '/^\d{4}-\d{2}$/', $maybe_month ) ) {
            $month = $maybe_month;
        }
    }

    $message = '';
    $type    = 'info';

    switch ( $action ) {
        case 'rotate':
            $rotated = wp_audio_reader_rotate_logs();
            if ( empty( $rotated ) ) {
                $message = __( 'No log files needed rotation.', 'wp-audio-reader' );
                $type    = 'info';
            } else {
                $count   = count( $rotated );
                $message = sprintf(
                    _n( 'Rotated %d log file.', 'Rotated %d log files.', $count, 'wp-audio-reader' ),
                    $count
                );
                $type = 'success';
            }
            war_log_admin(
                'INFO',
                __( 'Manual log rotation executed.', 'wp-audio-reader' ),
                array(
                    'action'  => 'rotate',
                    'user_id' => get_current_user_id(),
                    'rotated' => isset( $rotated ) ? count( $rotated ) : 0,
                )
            );
            break;
        case 'clean':
            $deleted = wp_audio_reader_cleanup_old_logs();
            if ( empty( $deleted ) ) {
                $message = __( 'No log files were removed.', 'wp-audio-reader' );
                $type    = 'info';
            } else {
                $count   = count( $deleted );
                $message = sprintf(
                    _n( 'Removed %d log file based on retention policy.', 'Removed %d log files based on retention policy.', $count, 'wp-audio-reader' ),
                    $count
                );
                $type = 'success';
            }
            war_log_admin(
                'INFO',
                __( 'Manual log cleanup executed.', 'wp-audio-reader' ),
                array(
                    'action'  => 'clean',
                    'user_id' => get_current_user_id(),
                    'deleted' => isset( $deleted ) ? count( $deleted ) : 0,
                )
            );
            break;
        case 'test_email':
            $settings = wp_audio_reader_get_logging_settings();
            if ( max( 0, absint( $settings['alert_rate_limit'] ) ) <= 0 ) {
                $message = __( 'Email alerts are currently disabled. Increase the rate limit to enable alerts.', 'wp-audio-reader' );
                $type    = 'error';
                war_log_admin(
                    'WARN',
                    __( 'Test alert email skipped because alerts are disabled.', 'wp-audio-reader' ),
                    array(
                        'action'  => 'test_email',
                        'user_id' => get_current_user_id(),
                    )
                );
                break;
            }

            $recipients = wp_audio_reader_get_alert_recipients();
            if ( empty( $recipients ) ) {
                $message = __( 'No valid alert recipients are configured.', 'wp-audio-reader' );
                $type    = 'error';
                war_log_admin(
                    'ERROR',
                    __( 'Test alert email failed: no recipients configured.', 'wp-audio-reader' ),
                    array(
                        'action'  => 'test_email',
                        'user_id' => get_current_user_id(),
                    )
                );
                break;
            }

            $subject = sprintf(
                /* translators: %s: site name */
                __( '[WP Audio Reader] Test security alert for %s', 'wp-audio-reader' ),
                wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES )
            );
            $body    = __( 'This is a test security alert from WP Audio Reader. If you received this email, alerts are configured correctly.', 'wp-audio-reader' );

            if ( wp_mail( $recipients, $subject, $body ) ) {
                $message = __( 'Test alert email sent successfully.', 'wp-audio-reader' );
                $type    = 'success';
                $log_level = 'INFO';
                $log_text  = __( 'Test alert email sent successfully.', 'wp-audio-reader' );
            } else {
                $message = __( 'Failed to send the test alert email. Check your mail configuration.', 'wp-audio-reader' );
                $type    = 'error';
                $log_level = 'ERROR';
                $log_text  = __( 'Test alert email failed to send.', 'wp-audio-reader' );
            }
            war_log_admin(
                $log_level,
                $log_text,
                array(
                    'action'      => 'test_email',
                    'user_id'     => get_current_user_id(),
                    'recipients'  => $recipients,
                    'email_sent'  => isset( $log_level ) && 'INFO' === $log_level,
                )
            );
            break;
        case 'download':
            if ( $month ) {
                $download_url = wp_nonce_url(
                    add_query_arg(
                        array(
                            'action' => 'wp_audio_reader_logs_download',
                            'stream' => $stream,
                            'month'  => $month,
                        ),
                        admin_url( 'admin-post.php' )
                    ),
                    'wp_audio_reader_logs_download'
                );
                wp_safe_redirect( $download_url );
                exit;
            }
            $message = __( 'Please select a log file to download.', 'wp-audio-reader' );
            $type    = 'error';
            break;
        case 'delete':
            if ( ! $month ) {
                $message = __( 'Please choose a log file to delete.', 'wp-audio-reader' );
                $type    = 'error';
                war_log_admin(
                    'WARN',
                    __( 'Log deletion requested without selecting a file.', 'wp-audio-reader' ),
                    array(
                        'action'  => 'delete',
                        'user_id' => get_current_user_id(),
                    )
                );
                break;
            }

            $result = wp_audio_reader_delete_log_month( $stream, $month );
            if ( is_wp_error( $result ) ) {
                $message = $result->get_error_message();
                $type    = 'error';
                war_log_admin(
                    'ERROR',
                    __( 'Log deletion failed.', 'wp-audio-reader' ),
                    array(
                        'action'  => 'delete',
                        'stream'  => $stream,
                        'month'   => $month,
                        'user_id' => get_current_user_id(),
                        'error'   => $message,
                    )
                );
            } else {
                $count   = count( $result );
                $message = sprintf(
                    _n( 'Deleted %d log file.', 'Deleted %d log files.', $count, 'wp-audio-reader' ),
                    $count
                );
                $type = 'success';
                war_log_admin(
                    'INFO',
                    __( 'Log file deleted.', 'wp-audio-reader' ),
                    array(
                        'action'  => 'delete',
                        'stream'  => $stream,
                        'month'   => $month,
                        'user_id' => get_current_user_id(),
                        'removed' => $count,
                    )
                );
                if ( 'user' === $stream ) {
                    war_log_admin(
                        'INFO',
                        __( 'User activity log cleared by administrator.', 'wp-audio-reader' ),
                        array(
                            'action'  => 'delete',
                            'stream'  => $stream,
                            'month'   => $month,
                            'user_id' => get_current_user_id(),
                        )
                    );
                }
            }
            break;
        default:
            $message = __( 'Invalid logs action.', 'wp-audio-reader' );
            $type    = 'error';
            war_log_admin(
                'WARN',
                __( 'Invalid logs action attempted.', 'wp-audio-reader' ),
                array(
                    'action'  => $action,
                    'user_id' => get_current_user_id(),
                )
            );
            break;
    }

    if ( '' !== $message ) {
        wp_audio_reader_add_logs_notice( $message, $type );
    }

    wp_safe_redirect( add_query_arg( array( 'page' => 'wp_audio_reader_logs' ), admin_url( 'admin.php' ) ) );
    exit;
}
add_action( 'admin_post_wp_audio_reader_logs_action', 'wp_audio_reader_handle_logs_action' );

function wp_audio_reader_handle_logs_download() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to download logs.', 'wp-audio-reader' ) );
    }

    check_admin_referer( 'wp_audio_reader_logs_download' );

    $stream = isset( $_GET['stream'] ) ? sanitize_key( wp_unslash( $_GET['stream'] ) ) : 'admin';
    $month  = isset( $_GET['month'] ) ? sanitize_text_field( wp_unslash( $_GET['month'] ) ) : '';

    $months_map = wp_audio_reader_get_available_log_months();
    if ( empty( $month ) || ! isset( $months_map[ $stream ] ) || ! isset( $months_map[ $stream ][ $month ] ) ) {
        set_transient(
            'wp_audio_reader_logs_notice',
            array(
                'message' => __( 'The selected log file could not be found.', 'wp-audio-reader' ),
                'type'    => 'error',
            ),
            MINUTE_IN_SECONDS
        );
        wp_safe_redirect( add_query_arg( array( 'page' => 'wp_audio_reader_logs' ), admin_url( 'admin.php' ) ) );
        exit;
    }

    $files = $months_map[ $stream ][ $month ];
    natsort( $files );
    $file = array_pop( $files );

    $filesystem = wp_audio_reader_get_filesystem();
    if ( ! $filesystem || ! $filesystem->exists( $file ) ) {
        set_transient(
            'wp_audio_reader_logs_notice',
            array(
                'message' => __( 'Unable to access the requested log file.', 'wp-audio-reader' ),
                'type'    => 'error',
            ),
            MINUTE_IN_SECONDS
        );
        wp_safe_redirect( add_query_arg( array( 'page' => 'wp_audio_reader_logs' ), admin_url( 'admin.php' ) ) );
        exit;
    }

    $content = $filesystem->get_contents( $file );
    if ( false === $content ) {
        set_transient(
            'wp_audio_reader_logs_notice',
            array(
                'message' => __( 'Unable to read the requested log file.', 'wp-audio-reader' ),
                'type'    => 'error',
            ),
            MINUTE_IN_SECONDS
        );
        wp_safe_redirect( add_query_arg( array( 'page' => 'wp_audio_reader_logs' ), admin_url( 'admin.php' ) ) );
        exit;
    }

    $filename = sprintf( '%s-%s.log', $stream, $month );

    nocache_headers();
    header( 'Content-Type: text/plain; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
    header( 'Content-Length: ' . strlen( $content ) );

    echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    exit;
}
add_action( 'admin_post_wp_audio_reader_logs_download', 'wp_audio_reader_handle_logs_download' );
