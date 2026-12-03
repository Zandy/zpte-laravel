<?php

/**
 * Laravel 桥真集成测试：走真实 Illuminate\View\Factory 链路
 * （EngineResolver + FileViewFinder + Factory——非 mock，vendor 已装）
 *
 * 前置：composer install（path repo 指向引擎仓 + laravel/framework）。
 * 覆盖：视图解析渲染 / 默认转义配置 / |raw 豁免 / include 子模板 /
 * ZpteRenderer 直通面 / validate 转发。
 */

require __DIR__ . '/../vendor/autoload.php';

use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Factory;
use Illuminate\View\FileViewFinder;
use Zpte\Laravel\ZpteRenderer;
use Zpte\Laravel\ZpteViewEngine;

if (!class_exists('Illuminate\View\Factory')) {
    echo "skip: laravel/framework 未安装（composer install 后重跑）\n";
    exit(0);
}

$pass = 0;
$fail = 0;
function t($cond, $msg)
{
    global $pass, $fail;
    if ($cond) {
        $pass++;
        echo "✓ $msg\n";
    } else {
        $fail++;
        echo "✗ FAIL: $msg\n";
    }
}

/* ── 装置：临时视图目录 ── */
$root = sys_get_temp_dir() . '/zte_lrv_' . uniqid() . '/';
$viewDir = $root . 'views/';
$cacheDir = $root . 'cache/';
mkdir($viewDir, 0777, true);
mkdir($cacheDir, 0777, true);
mkdir($viewDir . 'emails', 0777, true);
file_put_contents($viewDir . 'user.htm', '<p>你好 {$name}</p><!--{if $admin}-->[管理员]<!--{/if}-->');
file_put_contents($viewDir . 'raw.htm', '<p>{$html|raw}</p>');
file_put_contents($viewDir . 'sub.htm', '<!--{include "user.htm"}-->');
file_put_contents($viewDir . 'emails/welcome.htm', '欢迎 {$user}');

/* ── 引擎与 Laravel 视图工厂接线（AppServiceProvider 的 register/boot 等价路径） ── */
$config = array(
    'views_path' => $viewDir,
    'cache_path' => $cacheDir,
    'default_escape' => 'html',
    'validation' => true,
);
$files = new Filesystem();
$engine = new ZpteViewEngine($files, $config);

$resolver = new EngineResolver();
$resolver->register('zpte', function () use ($engine) {
    return $engine;
});
$finder = new FileViewFinder($files, array($viewDir));
$finder->addExtension('htm');
$factory = new Factory($resolver, $finder, new Dispatcher());
foreach (array('htm') as $ext) {
    $factory->addExtension($ext, 'zpte');
}

/* ── 1. View::make 等价渲染 + 默认转义 ── */
$html = $factory->make('user', array('name' => '<b>Tom</b>', 'admin' => false))->render();
t(strpos($html, '&lt;b&gt;Tom&lt;/b&gt;') !== false, 'View::make 链路渲染 + 默认转义生效');

/* ── 2. 条件指令照常 ── */
$html = $factory->make('user', array('name' => 'Tom', 'admin' => true))->render();
t(strpos($html, '[管理员]') !== false, 'if 指令在桥下照常编译');

/* ── 3. |raw 豁免 ── */
$html = $factory->make('raw', array('html' => '<em>ok</em>'))->render();
t(strpos($html, '<em>ok</em>') !== false, '|raw 逐输出豁免照常');

/* ── 4. include 子模板（相对模板名缓存键）── */
$html = $factory->make('sub', array('name' => 'Tom'))->render();
t(strpos($html, '你好') !== false, 'include 子模板照常');

/* ── 5. 子目录视图 ── */
$html = $factory->make('emails.welcome', array('user' => '乙'))->render();
t(strpos($html, '欢迎 乙') !== false, '子目录视图解析渲染');

/* ── 6. ZpteRenderer 直通面 ── */
$renderer = new ZpteRenderer($config);
$html = $renderer->render('user.htm', array('name' => '<i>丙</i>'));
t(strpos($html, '&lt;i&gt;丙&lt;/i&gt;') !== false, 'ZpteRenderer::render 转义渲染');

/* ── 7. validate 转发（合法 true / 非法数组）── */
t($renderer->validate('<b>ok</b>') === true, 'validate 合法模板返回 true');
$v = $renderer->validate('<!--{if $a}-->未闭合');
t(is_array($v) && isset($v[0]['code']), 'validate 非法模板返回 ZTE 分类数组');

/* ── 汇总 ── */
echo "\n通过: $pass / 失败: $fail\n";
exit($fail === 0 ? 0 : 1);
