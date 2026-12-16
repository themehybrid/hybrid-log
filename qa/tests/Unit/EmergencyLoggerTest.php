<?php

use Hybrid\Log\LogManager;
use Hybrid\Log\Tests\Fixtures\FakeApplication;

it( 'falls back to error_log when the storage folder cannot be written', function () {
    $blocker = sys_get_temp_dir() . '/hybrid-log-tests/blocker-' . bin2hex( random_bytes( 4 ) );
    is_dir( dirname( $blocker ) ) || mkdir( dirname( $blocker ), 0777, true );
    file_put_contents( $blocker, 'x' );

    $manager = new LogManager( new FakeApplication(
        [
            'logging' => [
                'default'  => 'broken',
                'channels' => [ 'broken' => [ 'driver' => 'nope' ] ],
            ],
        ],
        $blocker . '/storage'
    ) );

    $warnings = [];
    set_error_handler( static function ( $no, $message ) use ( &$warnings ) {
        // An @-suppressed error is not shown to anyone; only count visible ones.
        if ( error_reporting() & $no ) {
            $warnings[] = $message;
        }

        return true;
    } );
    $log = ini_set( 'error_log', sys_get_temp_dir() . '/hybrid-log-tests/php-error.log' );

    try {
        $manager->error( 'x' );
    } finally {
        restore_error_handler();
        ini_set( 'error_log', (string) $log );
    }

    expect( $warnings )->toBe( [] );
} );
