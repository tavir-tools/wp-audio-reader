<?php
if ( ! defined( 'ABSPATH' ) && PHP_SAPI !== 'cli' ) {
    exit;
}

if ( ! defined( 'WP_AUDIO_READER_I18N_AUDIT_VERSION' ) ) {
    define( 'WP_AUDIO_READER_I18N_AUDIT_VERSION', '1.0.0' );
}

if ( ! function_exists( 'wp_audio_reader_i18n_normalize_path' ) ) {
    function wp_audio_reader_i18n_normalize_path( $path ) {
        $path = str_replace( '\\', '/', $path );
        $path = preg_replace( '#/+#', '/', $path );
        return rtrim( $path, '/' );
    }
}

if ( ! function_exists( 'wp_audio_reader_i18n_collect_strings' ) ) {
    function wp_audio_reader_i18n_collect_strings( $root = null ) {
        if ( null === $root ) {
            $root = defined( 'WP_AUDIO_READER_PATH' ) ? WP_AUDIO_READER_PATH : dirname( __DIR__ ) . '/';
        }

        $root = wp_audio_reader_i18n_normalize_path( $root );
        $directories = array( 'admin', 'includes', 'assets/js' );
        $strings = array();

        foreach ( $directories as $relative ) {
            $target = $root . '/' . $relative;
            if ( ! is_dir( $target ) ) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator(
                    $target,
                    FilesystemIterator::SKIP_DOTS | FilesystemIterator::CURRENT_AS_FILEINFO
                ),
                RecursiveIteratorIterator::LEAVES_ONLY
            );

            foreach ( $iterator as $file ) {
                /** @var SplFileInfo $file */
                if ( ! $file->isFile() ) {
                    continue;
                }

                $extension = strtolower( $file->getExtension() );
                if ( ! in_array( $extension, array( 'php', 'js' ), true ) ) {
                    continue;
                }

                $content = file_get_contents( $file->getPathname() );
                if ( false === $content ) {
                    continue;
                }

                $pattern = '/(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\\(\\s*(["\'])((?:\\\\\\.|(?!\\1).)*?)\\1\\s*,\\s*["\']wp-audio-reader["\']\\s*\\)/s';
                if ( preg_match_all( $pattern, $content, $matches ) ) {
                    foreach ( $matches[2] as $match ) {
                        $strings[] = stripcslashes( $match );
                    }
                }
            }
        }

        $strings = array_values( array_unique( $strings ) );
        sort( $strings );

        return $strings;
    }
}

if ( ! function_exists( 'wp_audio_reader_i18n_parse_po' ) ) {
    function wp_audio_reader_i18n_parse_po( $path ) {
        $entries = array();

        if ( ! file_exists( $path ) ) {
            return $entries;
        }

        $handle = fopen( $path, 'r' );
        if ( ! $handle ) {
            return $entries;
        }

        $state  = null;
        $msgid  = '';
        $msgstr = '';

        while ( ( $line = fgets( $handle ) ) !== false ) {
            $line = rtrim( $line, "\r\n" );
            if ( '' === $line || '#' === $line[0] ) {
                continue;
            }

            if ( 0 === strpos( $line, 'msgid_plural' ) ) {
                $state  = null;
                $msgid  = '';
                $msgstr = '';
                continue;
            }

            if ( 0 === strpos( $line, 'msgid "' ) ) {
                if ( '' !== $msgid ) {
                    $entries[ stripcslashes( $msgid ) ] = stripcslashes( $msgstr );
                }

                $state  = 'msgid';
                $msgid  = substr( $line, 7, -1 );
                $msgstr = '';
                continue;
            }

            if ( 0 === strpos( $line, 'msgstr "' ) ) {
                $state  = 'msgstr';
                $msgstr = substr( $line, 8, -1 );
                continue;
            }

            if ( 0 === strpos( $line, 'msgstr[' ) ) {
                $state  = null;
                $msgid  = '';
                $msgstr = '';
                continue;
            }

            if ( 0 === strpos( $line, '"' ) && strlen( $line ) >= 2 ) {
                $value = substr( $line, 1, -1 );
                if ( 'msgid' === $state ) {
                    $msgid .= $value;
                } elseif ( 'msgstr' === $state ) {
                    $msgstr .= $value;
                }
            }
        }

        if ( '' !== $msgid ) {
            $entries[ stripcslashes( $msgid ) ] = stripcslashes( $msgstr );
        }

        fclose( $handle );

        unset( $entries[''] );

        return $entries;
    }
}

if ( ! function_exists( 'wp_audio_reader_run_i18n_audit' ) ) {
    function wp_audio_reader_run_i18n_audit( $root = null ) {
        if ( null === $root ) {
            $root = defined( 'WP_AUDIO_READER_PATH' ) ? WP_AUDIO_READER_PATH : dirname( __DIR__ ) . '/';
        }

        $strings = wp_audio_reader_i18n_collect_strings( $root );

        $languages = array(
            'en_US' => 'wp-audio-reader-en_US.po',
            'hu_HU' => 'wp-audio-reader-hu_HU.po',
        );

        $results       = array();
        $languages_dir = wp_audio_reader_i18n_normalize_path( $root . '/languages' );

        foreach ( $languages as $locale => $file ) {
            $path    = $languages_dir . '/' . $file;
            $entries = wp_audio_reader_i18n_parse_po( $path );
            $missing = array();

            foreach ( $strings as $string ) {
                if ( ! array_key_exists( $string, $entries ) || '' === trim( $entries[ $string ] ) ) {
                    $missing[] = $string;
                }
            }

            $results[ $locale ] = array(
                'file'    => $file,
                'missing' => $missing,
                'total'   => count( $strings ),
                'covered' => count( $strings ) - count( $missing ),
            );
        }

        $results['strings'] = $strings;

        return $results;
    }
}
