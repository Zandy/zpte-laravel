# ZPTE Laravel Bridge

Laravel 桥：把 [Zandy PHP Template Engine](https://zpte.dev)（ZPTE）接入 Laravel 视图系统——`.htm` 模板成为一等公民，`View::make('user')` 底层从 Blade 换成 ZPTE 编译引擎。

## 特性

- **零改造接入**：`View::make()` 代码一行不改，Finder 扩展名识别（`.htm` / `.zpte`）
- **编译缓存**：首请求编译、后续直接 include 产物（opcache 直接受益）；`precompile.php` / `watch.php` CLI 照常适用
- **默认转义打通**：桥配置 `default_escape => 'html'` 直通引擎 v1.18 安全默认值（XSS 兜底）
- **沙箱打通**：多租户/用户可写模板场景一键开沙箱（含策略对象）
- **结构校验转发**：`app('zpte')->validate()` 返回 ZTE 分类诊断

## 安装

```bash
composer require zandy/zpte-laravel
```

（引擎 `zandy/php-template-engine` 未上 Packagist 前，先在项目 composer.json 加 VCS 仓库直装——见引擎 README。）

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
