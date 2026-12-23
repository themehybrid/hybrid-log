<?php

namespace Hybrid\Log\Handlers;

use Closure;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Handler\HandlerInterface;
use Monolog\Level;
use Monolog\LogRecord;

/**
 * Sends log records to Sentry: through the wp-sentry plugin when it is active,
 * otherwise through the project's own Sentry SDK when one is configured.
 *
 * Which channels receive a record, and in what order, is left to the logging
 * configuration (a "stack" channel), as with every other driver.
 */
class SentryHandler extends AbstractProcessingHandler {

    /**
     * Hands a record to wp-sentry. Returns false when wp-sentry cannot send.
     *
     * @var \Closure|null
     */
    protected $wpSentry;

    /**
     * The project's own Sentry SDK handler, when configured.
     *
     * @var \Monolog\Handler\HandlerInterface|null
     */
    protected $sdk;

    /**
     * Create a new handler instance.
     *
     * @param \Closure|null                          $wpSentry
     * @param \Monolog\Handler\HandlerInterface|null $sdk
     * @param int|string|\Monolog\Level              $level
     * @param bool                                   $bubble
     */
    public function __construct(
        ?Closure $wpSentry,
        ?HandlerInterface $sdk,
        int|string|Level $level = Level::Debug,
        bool $bubble = true
    ) {
        parent::__construct( $level, $bubble );

        $this->wpSentry = $wpSentry;
        $this->sdk      = $sdk;
    }

    /**
     * Send the record through the first available route.
     *
     * @param \Monolog\LogRecord $record
     */
    protected function write( LogRecord $record ): void {
        // Decided per record: wp-sentry may load after the first log call.
        if ( $this->wpSentry && ( $this->wpSentry )( $record ) ) {
            return;
        }

        $this->sdk?->handle( $record );
    }

}
