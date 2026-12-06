# ZPTE Laravel Bridge

Laravel bridge: plugs [Zandy PHP Template Engine](https://zpte.dev) (ZPTE) into the Laravel view system — `.htm` templates become first-class citizens, and `View::make('user')` renders them through the ZPTE compilation engine.

## Features

- **Zero-refactor integration**: not a single line of `View::make()` code changes; Finder extension-name recognition (`.htm` / `.zpte`)
- **Compile cache**: first request compiles, subsequent requests directly include the artifact (opcache benefits immediately); the `precompile.php` / `watch.php` CLIs keep working as usual
- **Default escaping wired through**: the bridge config `default_escape => 'html'` passes straight to the engine's default-escape safety switch (XSS fallback)
- **Sandbox wired through**: one switch enables the sandbox for multi-tenant / user-writable template scenarios (policy object included)
- **Structural validation forwarding**: `app('zpte')->validate()` returns ZTE-classified diagnostics

## Installation

```bash
composer require zandy/zpte-laravel
```

(Both the engine and the bridge are published on Packagist, so `composer require` works directly; only unreleased in-development versions need a VCS/path repository added to composer.json.)

## Usage

No manual registration needed after package auto-discovery. Publish the config (optional):

```bash
php artisan vendor:publish --tag=zpte-config
```

Put templates in `resources/views/` (`.htm`); controllers stay as usual:

```php
return view('user', ['name' => 'Tom']);          // resources/views/user.htm
return view('emails.welcome', ['user' => '乙']); // subdirectory template
```

Programmatic passthrough (bypassing the View Finder):

```php
app('zpte')->render('user.htm', ['name' => 'Tom']);
app('zpte')->validate('<!--{if $a}-->…<!--{/if}-->');  // true | array of ZTE diagnostics
```

## Configuration (config/zpte.php)

| Key | Default | Description |
|---|---|---|
| `views_path` | `resources/views` | View root (shared root of the Finder and ZPTE template names) |
| `cache_path` | `storage/framework/views/zpte` | Compiled-artifact directory |
| `extensions` | `['.htm', '.zpte']` | Extensions routed to the ZPTE engine |
| `default_escape` | `null` | Default escape context ('html' strongly recommended in production) |
| `validation` | `true` | Dev-time structural validation (can be turned off in production, saving 15~21% of compile time) |
| `sandbox` / `sandbox_policy` | `false` / `null` | Expression sandbox (must be on for user-writable templates) |

## Tests

```bash
composer install   # path repo points to the local engine repo; removable once Packagist is reachable
php tests/BridgeTest.php
```

The tests run through the real `Illuminate\View\Factory` chain (EngineResolver + FileViewFinder), not mocks.

## Version compatibility

| Bridge version | Laravel | PHP |
|---|---|---|
| 1.x | 9 / 10 / 11 / 12 | >= 8.0 |
