<?php

use Hybrid\Log\Handlers\SentryHandler;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\Logger as Monolog;
use Sentry\Event;
use Sentry\Transport\Result;
use Sentry\Transport\ResultStatus;
use Sentry\Transport\TransportInterface;

class QaSentryTransport implements TransportInterface {

    public array $events = [];

    public function send( Event $event ): Result {
        $this->events[] = $event;

        return new Result( ResultStatus::success(), $event );
    }

    public function close( ?int $timeout = null ): Result {
        return new Result( ResultStatus::success() );
    }

}

function sentryLogPath(): string {
    return rtrim( sys_get_temp_dir(), '/\\' ) . DIRECTORY_SEPARATOR . 'hybrid-log-tests'
        . DIRECTORY_SEPARATOR . 'sentry.log';
}

function sentryLogger( ?Closure $wpSentry, ?TestHandler $sdk, $level = Level::Debug ): Monolog {
    return new Monolog( 'test', [ new SentryHandler( $wpSentry, $sdk, $level ) ] );
}

beforeEach( function () {
    if ( file_exists( sentryLogPath() ) ) {
        unlink( sentryLogPath() );
    }
} );

it( 'uses wp-sentry when it takes the record', function () {
    $sdk = new TestHandler();

    sentryLogger( fn() => true, $sdk )->error( 'x' );

    expect( $sdk->getRecords() )->toHaveCount( 0 );
} );

it( 'sends uncaught records on the sdk route', function () {
    $sdk = new TestHandler();

    sentryLogger( fn() => false, $sdk )->error( 'x', [ 'hybrid_uncaught' => true ] );

    expect( $sdk->getRecords() )->toHaveCount( 1 );
} );

it( 'drops the record when no route exists', function () {
    sentryLogger( fn() => false, null )->error( 'x' );
} )->throwsNoExceptions();

it( 'decides the route per record', function () {
    $calls = 0;
    $sdk   = new TestHandler();

    $logger = sentryLogger( function () use ( &$calls ) {
        return ++$calls > 1;
    }, $sdk );
    $logger->error( 'first' );
    $logger->error( 'second' );

    expect( $sdk->getRecords() )->toHaveCount( 1 )
        ->and( $sdk->getRecords()[0]->message )->toBe( 'first' );
} );

it( 'honours level', function () {
    $called = false;

    sentryLogger( function () use ( &$called ) {
        return $called = true;
    }, null, Level::Error )->warning( 'x' );

    expect( $called )->toBeFalse();
} );

it( 'leaves file copies to the stack when sentry is unavailable', function () {
    $manager = makeManager( [
        'default'  => 'stack',
        'channels' => [
            'stack'  => [
                'driver'   => 'stack',
                'channels' => [ 'single', 'sentry' ],
            ],
            'single' => [
                'driver' => 'single',
                'path'   => sentryLogPath(),
            ],
            'sentry' => [ 'driver' => 'sentry' ],
        ],
    ] );

    $manager->channel( 'stack' )->error( 'stacked' );

    expect( substr_count( (string) file_get_contents( sentryLogPath() ), 'stacked' ) )->toBe( 1 );
} );

it( 'defaults the level to debug like other drivers', function () {
    $transport = new QaSentryTransport();
    $manager   = makeManager( [
        'channels' => [
            'sentry' => [
                'driver'  => 'sentry',
                'dsn'     => 'https://public@sentry.invalid/1',
                'options' => [ 'transport' => $transport ],
            ],
        ],
    ] );

    $manager->channel( 'sentry' )->debug( 'low' );

    expect( $transport->events )->toHaveCount( 1 );
} );

it( 'sends to the project sentry sdk when a dsn is set', function () {
    $transport = new QaSentryTransport();
    $manager   = makeManager( [
        'channels' => [
            'sentry' => [
                'driver'  => 'sentry',
                'level'   => 'error',
                'dsn'     => 'https://public@sentry.invalid/1',
                'options' => [ 'transport' => $transport ],
            ],
        ],
    ] );
    $e         = new RuntimeException( 'boom' );

    $manager->channel( 'sentry' )->error( 'boom', [ 'exception' => $e ] );

    expect( $transport->events )->toHaveCount( 1 )
        ->and( $transport->events[0]->getExceptions()[0]->getValue() )->toBe( 'boom' );
} );
