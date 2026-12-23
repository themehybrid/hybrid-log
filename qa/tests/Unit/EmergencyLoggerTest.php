<?php

use Hybrid\Log\LogManager;
use Hybrid\Log\Tests\Fixtures\FakeApplication;
use Monolog\Handler\StreamHandler;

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

function emergencyLogger( string $path ) {
    $manager = new LogManager( new FakeApplication( [
        'logging' => [ 'channels' => [ 'emergency' => [ 'path' => $path ] ] ],
    ], sys_get_temp_dir() ) );

    return ( new ReflectionMethod( $manager, 'createEmergencyLogger' ) )->invoke( $manager );
}

it( 'writes the entry to error_log when the log file is read-only', function () {
    $dir  = sys_get_temp_dir() . '/hybrid-log-tests';
    $file = $dir . '/read-only-' . bin2hex( random_bytes( 4 ) ) . '.log';
    $sink = $dir . '/sink-' . bin2hex( random_bytes( 4 ) ) . '.log';
    is_dir( $dir ) || mkdir( $dir, 0777, true );
    file_put_contents( $file, '' );
    chmod( $file, 0444 );
    $log = ini_set( 'error_log', $sink );

    try {
        emergencyLogger( $file )->error( 'kept entry' );

        expect( (string) file_get_contents( $sink ) )->toContain( 'kept entry' );
    } finally {
        ini_set( 'error_log', (string) $log );
        chmod( $file, 0666 );
        array_map( 'unlink', array_filter( [ $file, $sink ], 'file_exists' ) );
    }
} );

it( 'keeps a stream as the emergency path', function () {
    $handler = emergencyLogger( 'php://stderr' )->getLogger()->getHandlers()[0];

    expect( $handler )->toBeInstanceOf( StreamHandler::class )
        ->and( $handler->getUrl() )->toBe( 'php://stderr' );
} );
