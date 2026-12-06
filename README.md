English | [中文](#zpte-laravel-bridge中文版)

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

---

[English](#zpte-laravel-bridge) | 中文

# ZPTE Laravel Bridge（中文版）

Laravel 桥：把 [Zandy PHP Template Engine](https://zpte.dev)（ZPTE）接入 Laravel 视图系统——`.htm` 模板成为一等公民，`View::make('user')` 底层渲染切换到 ZPTE 编译引擎。

## 特性

- **零改造接入**：`View::make()` 代码一行不改，Finder 扩展名识别（`.htm` / `.zpte`）
- **编译缓存**：首请求编译、后续直接 include 产物（opcache 直接受益）；`precompile.php` / `watch.php` CLI 照常适用
- **默认转义打通**：桥配置 `default_escape => 'html'` 直通引擎默认转义安全开关（XSS 兜底）
- **沙箱打通**：多租户/用户可写模板场景一键开沙箱（含策略对象）
- **结构校验转发**：`app('zpte')->validate()` 返回 ZTE 分类诊断

## 安装

```bash
composer require zandy/zpte-laravel
```

（引擎与桥均已发布到 Packagist，直接 `composer require` 即可；仅开发未发布版本时才需在 composer.json 加 VCS/path 仓库。）

## 使用

自动发现后无需手动注册。发布配置（可选）：

```bash
php artisan vendor:publish --tag=zpte-config
```

模板放 `resources/views/`（`.htm`），控制器照常：

```php
return view('user', ['name' => 'Tom']);          // resources/views/user.htm
return view('emails.welcome', ['user' => '乙']); // 子目录模板
```

编程式直通（不经过 View Finder）：

```php
app('zpte')->render('user.htm', ['name' => 'Tom']);
app('zpte')->validate('<!--{if $a}-->…<!--{/if}-->');  // true | ZTE 诊断数组
```

## 配置（config/zpte.php）

| 键 | 默认 | 说明 |
|---|---|---|
| `views_path` | `resources/views` | 视图根（Finder 与 ZPTE 模板名共同根） |
| `cache_path` | `storage/framework/views/zpte` | 编译产物目录 |
| `extensions` | `['.htm', '.zpte']` | 走 ZPTE 引擎的扩展名 |
| `default_escape` | `null` | 默认转义上下文（'html' 强烈建议生产开启） |
| `validation` | `true` | 开发期结构校验（生产可关，省 15~21% 编译时间） |
| `sandbox` / `sandbox_policy` | `false` / `null` | 表达式沙箱（用户可写模板必开） |

## 测试

```bash
composer install   # path repo 指向本地引擎仓；Packagist 通后可撤
php tests/BridgeTest.php
```

测试走真实 `Illuminate\View\Factory` 链路（EngineResolver + FileViewFinder），非 mock。

## 版本兼容

| 桥版本 | Laravel | PHP |
|---|---|---|
| 1.x | 9 / 10 / 11 / 12 | >= 8.0 |
