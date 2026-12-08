<?php

use Hybrid\Log\Formatters\JsonFormatter;
use Monolog\Level;
use Monolog\LogRecord;

class QaContextException extends RuntimeException {

    public function context(): array {
        return [ 'order' => 42 ];
    }

}

it( 'writes one JSON object per line with the exception context', function () {
    $record = new LogRecord(
        new DateTimeImmutable( '2026-12-08 10:00:00' ),
        'qa',
        Level::Error,
        'failed',
        [ 'exception' => new QaContextException( 'boom' ) ]
    );

    $line    = ( new JsonFormatter() )->format( $record );
    $decoded = json_decode( trim( $line ), true );

    expect( substr_count( $line, "\n" ) )->toBe( 1 )
        ->and( $decoded['message'] )->toBe( 'failed' )
        ->and( $decoded['context']['exception']['class'] )->toBe( QaContextException::class )
        ->and( $decoded['context']['exception']['order'] )->toBe( 42 );
} );
