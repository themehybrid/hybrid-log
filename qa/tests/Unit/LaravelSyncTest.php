<?php

use Hybrid\Log\Logger;
use Monolog\Handler\RotatingFileHandler;

enum QaLogChannel: string {
    case Single = 'single';
}

function handlerProperty( RotatingFileHandler $handler, string $name ): mixed {
    return ( new ReflectionProperty( $handler, $name ) )->getValue( $handler );
}

beforeEach( function () {
    $path = rtrim( sys_get_temp_dir(), '/\\' ) . DIRECTORY_SEPARATOR . 'hybrid-log-tests'
        . DIRECTORY_SEPARATOR . 'sync.log';

    $this->manager = makeManager( [
        'default'  => 'single',
        'channels' => [
            'single'  => [
                'driver' => 'single',
                'path'   => $path,
            ],
            'daily'   => [
                'driver'    => 'daily',
                'path'      => $path,
                'max_files' => 5,
                'days'      => 9,
            ],
            'monthly' => [
                'driver' => 'monthly',
                'path'   => $path,
            ],
            'custom'  => [ 'driver' => 'custom' ],
        ],
    ] );
} );

it( 'builds a monthly driver that rotates per month and keeps 3 files', function () {
    $handler = $this->manager->channel( 'monthly' )->getLogger()->getHandlers()[0];

    expect( $handler )->toBeInstanceOf( RotatingFileHandler::class )
        ->and( handlerProperty( $handler, 'dateFormat' ) )->toBe( RotatingFileHandler::FILE_PER_MONTH )
        ->and( handlerProperty( $handler, 'maxFiles' ) )->toBe( 3 );
} );

it( 'lets max_files win over days on the daily driver', function () {
    $handler = $this->manager->channel( 'daily' )->getLogger()->getHandlers()[0];

    expect( handlerProperty( $handler, 'dateFormat' ) )->toBe( RotatingFileHandler::FILE_PER_DAY )
        ->and( handlerProperty( $handler, 'maxFiles' ) )->toBe( 5 );
} );

it( 'names an on-demand stack after the channel given', function () {
    expect( $this->manager->stack( [ 'single' ], 'mine' )->getLogger()->getName() )->toBe( 'mine' );
} );

it( 'accepts a static closure as a custom driver', function () {
    $this->manager->extend( 'custom', static fn( $app, $config ) => new Monolog\Logger( 'custom' ) );

    expect( $this->manager->channel( 'custom' )->getLogger()->getName() )->toBe( 'custom' );
} );

it( 'resolves a channel from an enum', function () {
    expect( $this->manager->channel( QaLogChannel::Single ) )->toBeInstanceOf( Logger::class );
} );

it( 'sets the default driver from an enum', function () {
    $this->manager->setDefaultDriver( QaLogChannel::Single );

    expect( $this->manager->getDefaultDriver() )->toBe( 'single' );
} );
