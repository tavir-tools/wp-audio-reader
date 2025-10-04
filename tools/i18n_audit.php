#!/usr/bin/env php
<?php
require_once __DIR__ . '/../includes/i18n-audit.php';

$root = dirname( __DIR__ ) . '/';
$results = wp_audio_reader_run_i18n_audit( $root );
if ( empty( $results ) ) {
    echo "No results.\n";
    exit( 0 );
}

foreach ( array( 'en_US', 'hu_HU' ) as $locale ) {
    if ( empty( $results[ $locale ] ) ) {
        continue;
    }
    $data = $results[ $locale ];
    $missing = isset( $data['missing'] ) ? $data['missing'] : array();
    $count_missing = is_array( $missing ) ? count( $missing ) : 0;
    echo sprintf( "Locale: %s\n", $locale );
    echo sprintf( "  Covered: %d/%d\n", $data['covered'], $data['total'] );
    echo sprintf( "  Missing: %d\n", $count_missing );
    if ( $count_missing > 0 ) {
        $examples = array_slice( $missing, 0, 10 );
        foreach ( $examples as $msg ) {
            echo '    - ' . $msg . "\n";
        }
    }
    echo "\n";
}
exit( 0 );
