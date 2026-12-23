# Hybrid Log

PSR-3 logging for Hybrid Core, built on [Monolog](https://github.com/Seldaek/monolog).
Configure named channels, write to one or several at once, and attach contextual data that follows every log entry.

## Requirements

* PHP 8.3+
* [Hybrid Tools](https://github.com/themehybrid/hybrid-tools) 3.0+
* [Composer](https://getcomposer.org/)

## Installation

```sh
composer require themehybrid/hybrid-log
```

Register both service providers during bootstrap. `LogServiceProvider` is required; `ContextServiceProvider` backs the `Context` facade and is expected by the log manager.

```php
$slug->provider( \Hybrid\Log\LogServiceProvider::class );
$slug->provider( \Hybrid\Log\Context\ContextServiceProvider::class );
```

## Configuration

Channels are defined in `/config/logging.php`. `default` names the channel used when you don't pick one.

```php
<?php

use Monolog\Handler\NullHandler;
use function Hybrid\storage_path;
use function Hybrid\Tools\env;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Log Channel
    |--------------------------------------------------------------------------
    |
    | This option defines the default log channel that gets used when writing
    | messages to the logs. The name specified in this option should match
    | one of the channels defined in the "channels" configuration array.
    |
    */

    'default'  => env( 'LOG_CHANNEL', 'stack' ),

    /*
    |--------------------------------------------------------------------------
    | Deprecations Log Channel
    |--------------------------------------------------------------------------
    |
    | This option controls the log channel that should be used to log warnings
    | regarding deprecated PHP and library features. This allows you to get
    | your application ready for upcoming major versions of dependencies.
    |
    */

	'deprecations' => [
		'channel' => env( 'LOG_DEPRECATIONS_CHANNEL', 'null' ),
		'trace'   => false,
	],

    /*
    |--------------------------------------------------------------------------
    | Log Channels
    |--------------------------------------------------------------------------
    |
    | Here you may configure the log channels for your application. Out of
    | the box, hybrid uses the Monolog PHP logging library. This gives
    | you a variety of powerful log handlers / formatters to utilize.
    |
    | Available Drivers: "single", "daily", "monthly", "slack", "syslog",
    |                    "errorlog", "monolog", "sentry",
    |                    "custom", "stack"
    |
    */

    'channels' => [

        'stack'     => [
            'driver'            => 'stack',
            'channels'          => explode( ',', (string) env( 'LOG_STACK', 'single,daily' ) ),
            'ignore_exceptions' => false,
        ],

        'single'    => [
            'driver' => 'single',
            'path'   => storage_path( 'logs/hybrid-core.log' ),
            'level'  => env( 'LOG_LEVEL', 'debug' ),
        ],

        'daily'     => [
            'driver' => 'daily',
            'path'   => storage_path( 'logs/hybrid-core.log' ),
            'level'  => env( 'LOG_LEVEL', 'debug' ),
            'days'   => 14,
        ],

        'null'      => [
            'driver'  => 'monolog',
            'handler' => NullHandler::class,
        ],

        // Used when no other channel can be resolved. Keep it simple.
        'emergency' => [
            'path' => storage_path( 'logs/hybrid-core.log' ),
        ],

        'sentry'     => [
            'driver' => 'sentry',
            'level'  => 'error', // The lowest level this channel sends.
            'bubble' => true, // Whether the messages that are handled can bubble up the stack or not
        ],
    ],

];
```

The `emergency` channel writes to its `path`. If that folder or file cannot be written, for example on a read-only host, it writes to PHP's `error_log` instead and raises no error. A stream path such as `php://stderr` is used as is.

### Drivers

| Driver | Writes to |
| --- | --- |
| `single` | One file |
| `daily` | One file per day, keeping `max_files` or `days` files |
| `monthly` | One file per month, keeping `max_files` files (3 by default) |
| `stack` | Several channels at once, listed in `channels` |
| `syslog` | System log |
| `errorlog` | PHP's error log |
| `slack` | A Slack incoming webhook (`url`, `username`, `emoji`) |
| `sentry` | Sentry, through the wp-sentry plugin or the Sentry SDK (`dsn`, `options`) |
| `monolog` | Any Monolog handler, named in `handler` with `with` for constructor args |
| `custom` | A factory class named in `via`, returning a Monolog instance |

`level` accepts any PSR-3 level name and defaults to `debug`.

### Formatting log lines

A channel can name a Monolog formatter with the `formatter` key. To write one
JSON object per line, use `Hybrid\Log\Formatters\JsonFormatter`:

```php
'json' => [
	'driver'    => 'single',
	'path'      => storage_path( 'logs/hybrid-core.json.log' ),
	'level'     => env( 'LOG_LEVEL', 'debug' ),
	'formatter' => \Hybrid\Log\Formatters\JsonFormatter::class,
],
```

If a logged exception has a `context()` method, the array it returns is added to
that exception's entry in the JSON. Use `formatter_with` to pass constructor
arguments to the formatter.

### Sending logs to Sentry

The `sentry` driver sends each log entry to Sentry. It picks where to send in
this order:

1. The [wp-sentry](https://wordpress.org/plugins/wp-sentry-integration/) plugin,
   when it is active and has a DSN (the address Sentry gives your project).
2. The Sentry SDK in your own project, when `sentry/sentry` ^4 is installed and
   the channel sets `dsn`. Use `options` to pass extra SDK options. The driver
   builds its own private client with default integrations off, so it does not
   replace another plugin's Sentry setup.
3. Neither: the entry is not sent.

The driver does not write to any other channel. To keep a file copy, put it in
a `stack` with `daily` or `single`:

```php
'stack'  => [
	'driver'   => 'stack',
	'channels' => [ 'daily', 'sentry' ],
],

'sentry' => [
	'driver' => 'sentry',
	'level'  => 'error',
	'dsn'    => env( 'SENTRY_DSN' ),
],
```

`level` defaults to `debug`, as for other drivers. `bubble` and `action_level`
work as they do for other drivers. `formatter` is ignored: Sentry receives the
raw message.

Of the log context, only an `exception` reaches Sentry. Other keys, such as
`[ 'order' => 42 ]`, are not sent. Through wp-sentry, an entry with an exception
sends the exception without the log message or level.

Entries whose context has `'hybrid_uncaught' => true` are not sent through
wp-sentry, because wp-sentry already captures uncaught exceptions and fatal
errors itself. Hybrid Core sets this flag.

`sentry/sentry` is a suggested package, not a requirement. Install it with
`composer require sentry/sentry` only if you use the SDK route.

## Writing logs

```php
use Hybrid\Log\Facades\Log;

Log::emergency( $message );
Log::alert( $message );
Log::critical( $message );
Log::error( $message );
Log::warning( $message );
Log::notice( $message );
Log::info( $message );
Log::debug( $message );
```

Pass contextual data as a second argument:

```php
Log::info( 'Order shipped.', [ 'order_id' => 42 ] );
```

### Choosing a channel

```php
Log::channel( 'daily' )->info( 'Something happened.' );

// Write to several channels in one call.
Log::stack( [ 'single', 'daily' ] )->info( 'Something happened.' );

// Build a channel on the fly, without adding it to config.
Log::build( [
    'driver' => 'single',
    'path'   => storage_path( 'logs/audit.log' ),
] )->info( 'Something happened.' );
```

### Sharing context

`withContext()` adds data to every subsequent entry on that channel. `shareContext()` does the same across all channels, including ones resolved later.

```php
Log::withContext( [ 'request_id' => $id ] );
Log::shareContext( [ 'tenant' => $tenant ] );
```

## Context

The `Context` facade holds data that is attached to every log entry automatically, so you don't have to thread it through your call stack.

```php
use Hybrid\Log\Facades\Context;

Context::add( 'user_id', 7 );
Context::add( [ 'locale' => 'en_US', 'theme' => 'default' ] );

Context::get( 'user_id' );        // 7
Context::has( 'user_id' );        // true
Context::forget( 'user_id' );
```

Hidden context is kept out of log entries. Use it for values you want available to your own code but not written to disk.

```php
Context::addHidden( 'api_token', $token );
Context::getHidden( 'api_token' );
```

Other useful methods:

```php
Context::addIf( 'key', 'value' );       // Only writes when the key is absent.
Context::push( 'breadcrumbs', 'step' ); // Appends to an array.
Context::pop( 'breadcrumbs' );
Context::increment( 'queries' );
Context::only( [ 'user_id' ] );
Context::except( [ 'user_id' ] );
Context::flush();
```

`scope()` runs a callback with extra context, then restores the previous state — even if the callback throws.

```php
$result = Context::scope( function () {
    Log::info( 'Inside the scope.' ); // Includes job_id.

    return $this->handle();
}, [ 'job_id' => $id ] );
```

Each `add`, `push` and `increment` variant has a `Hidden` counterpart: `addHiddenIf()`, `pushHidden()`, `popHidden()`, `onlyHidden()`, and so on.

## Helper functions

```php
use function Hybrid\Log\logger;
use function Hybrid\Log\logs;
use function Hybrid\Log\context;
use function Hybrid\Log\info;

logger( 'A debug message.', [ 'key' => 'value' ] );
logger()->error( 'Something broke.' );  // No arguments returns the logger.

logs();            // The LogManager.
logs( 'daily' );   // A specific channel.

context( 'user_id' );              // Read.
context( [ 'user_id' => 7 ] );     // Write.
context();                         // The Context repository.

info( 'An informational message.' );
```

## Listening for log entries

```php
Log::listen( function ( \Hybrid\Log\Events\MessageLogged $event ) {
    // $event->level, $event->message, $event->context
} );
```

## Testing

```sh
cd qa
composer install
composer test
```

## Copyright and License

This project is licensed under the [GNU GPL](https://www.gnu.org/licenses/old-licenses/gpl-2.0.html), version 2 or later.

2008&thinsp;&ndash;&thinsp;2026 &copy; [Theme Hybrid](https://themehybrid.com).

## Third-Party Licenses

Hybrid Log utilizes code from the illuminate/log package.

Repository: <https://github.com/illuminate/log>

License: MIT License - <https://opensource.org/licenses/MIT>

Copyright (c) Taylor Otwell
