# Change Log

You can see the changes made via the [commit log](https://github.com/themehybrid/hybrid-log/commits/main) for the latest release.

## [1.0.0-beta.7] - 2026-12-23

### Breaking

- **PHP 8.3 is the minimum version.**
  - **You'll notice:** Composer refuses to install on PHP 8.2.
  - **Fix:** run PHP 8.3 or newer.
  - **Why:** Laravel 13, which this release tracks, requires PHP 8.3.
- **Hybrid Tools 3.0 is required.** `LogManager` uses
  `Hybrid\Tools\RebindsCallbacksToSelf`, which Hybrid Tools 2.x does not have.
  `composer.json` does not list `themehybrid/hybrid-tools` under `require`, so
  Composer does not stop you from installing this release next to 2.x.
  - **You'll notice:** a fatal error,
    `Trait "Hybrid\Tools\RebindsCallbacksToSelf" not found`, when `LogManager`
    loads.
  - **Fix:** require Hybrid Tools 3.0 in your project.

  ```sh
  composer require "themehybrid/hybrid-tools:~3.0@alpha"
  ```

- **`ContextLogProcessor` moves to `Hybrid\Log\Contracts`.**
  - **You'll notice:** `Interface "Hybrid\Contracts\Log\ContextLogProcessor"
    not found` once `hybrid-contracts` 3.0 is installed. The old name was in
    `hybrid-contracts` 2.x. 3.0 drops it with no alias.
  - **Fix:** change the import from `Hybrid\Contracts\Log\ContextLogProcessor`
    to `Hybrid\Log\Contracts\ContextLogProcessor`. The interface body is
    unchanged.
  - **Why:** `hybrid-contracts` now holds only the contracts Hybrid Core needs
    to boot. A package's own contracts ship with it.

  Before:

  ```php
  use Hybrid\Contracts\Log\ContextLogProcessor;
  ```

  After:

  ```php
  use Hybrid\Log\Contracts\ContextLogProcessor;
  ```

### Added

- a `monthly` driver, which rotates the log file each month and keeps 3 files
  unless `max_files` says otherwise
- the `daily` driver reads `max_files`; when both are set, it wins over `days`
- `Log::channel()`, `driver()`, `setDefaultDriver()` and `forgetChannel()`
  accept a backed enum in place of the channel name
- `Hybrid\Log\Formatters\JsonFormatter` writes each log record as one line of
  JSON, which log shippers can read. To use it, set
  `'formatter' => \Hybrid\Log\Formatters\JsonFormatter::class` on a channel in
  `config/logging.php`. If a logged exception has a `context()` method, its
  array is added to that exception's entry in the JSON.
- a `sentry` driver, which sends each log entry to Sentry through the wp-sentry
  plugin when it is active and has a DSN, otherwise through the project's own
  `sentry/sentry` ^4 SDK when the channel sets `dsn`, otherwise sends nothing.
  Theme configs that already listed `'driver' => 'sentry'` failed before
  because no such driver existed. To keep a file copy, put `sentry` in a `stack`
  with `daily` or `single`.
- the `sentry` driver ignores `formatter`. Of the log context it sends only an
  `exception`. Through wp-sentry, an entry with an exception sends the exception
  without the log message or level.
- entries with `hybrid_uncaught` set to `true` in their context are not sent
  through wp-sentry, because wp-sentry captures uncaught exceptions and fatal
  errors itself
- `sentry/sentry` is a suggested package, not a required one

### Fixed

- `LogManager::stack( $channels, $channel )` names the stack after `$channel`.
  Before, the name was ignored and the stack took the fallback channel name.
- `LogManager::extend()` accepts a `static` closure. Before, binding it to the
  manager failed and the driver could not be created.
- The emergency logger writes to PHP's `error_log` when its log folder or file
  cannot be written, such as on a read-only host. Before, Monolog threw
  `UnexpectedValueException` while handling an earlier failure, which could end
  in a blank page.

### Changed

- sync with https://github.com/illuminate/log/releases/tag/v13.45.0
- the test suite moved to `qa/`. Release archives no longer include `qa/`,
  `CHANGELOG.md` or `CONTRIBUTING.md`.

## [1.0.0-beta.6] - 2026-08-05

### Added

- Pest test suite covering `Logger`, `LogManager`, the context `Repository`, and log configuration parsing.
- Development dependencies on `pestphp/pest`, `alvarodelera/pest-wp-plugin`, `themehybrid/hybrid-tools`, and `themehybrid/hybrid-contracts`, plus a `composer test` script.

### Fixed

- `Hybrid\Log\Context\Repository` called `value()` and `tap()` unqualified, which resolved to the global namespace instead of `Hybrid\Tools`. This made `get()`, `getHidden()`, `pull()`, `pullHidden()`, `remember()`, `rememberHidden()`, `increment()`, and `decrement()` fatal on every call.

### Removed

- Duplicate, unreachable declaration of the `logs()` helper in `functions-helpers.php`. Its return type has been moved onto the remaining declaration.

### Changed

- Corrected the `psr/log-implementation` constraint in `provide`, which used a caret range that carries no meaning there.
- Rewrote the README around installation, channel configuration, the `Log` and `Context` APIs, and the helper functions.

## [1.0.0-beta.5] - 2026-06-02

### Changed

- sync with https://github.com/illuminate/log/releases/tag/v12.58.0
- sync with https://github.com/illuminate/support/releases/tag/v12.58.0
- sync with https://github.com/laravel/framework/releases/tag/v12.58.0
- Update copyright date
- Requires PHP 8.2 as minimum version

## [1.0.0-beta.4] - 2024-08-21

### Changed

- Refactor: Ensure LogManager compatibility with Monolog v2 and adjust code for LogRecord array support.

## [1.0.0-beta.3] - 2024-08-02

### Changed

- sync with https://github.com/illuminate/log/releases/tag/v11.18.1
- sync with https://github.com/illuminate/support/releases/tag/v11.18.1
- sync with https://github.com/laravel/framework/releases/tag/v11.18.1
- Add composer sort-packages configuration
- Lint composer.json
- Lint php
- Update copyright date
- Added: Context support to the log package, enabling better contextual logging within the applications.

## [1.0.0-beta.2] - 2024-06-24

### Changed

- Fixed readme typo
- Instead of suggest, require `monolog/monolog`, `psr/log`
- Add few log helper functions
- cleanup chore

## [1.0.0-beta.1] - 2023-09-22

### Added

- Launch.  Everything's new!
