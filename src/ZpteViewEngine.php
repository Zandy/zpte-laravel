<?php

namespace Zpte\Laravel;

use Illuminate\Contracts\View\Engine as EngineContract;
use Illuminate\Filesystem\Filesystem;

/**
 * Laravel 视图引擎桥：把 .htm/.zpte 模板交给 ZPTE 渲染
 *
 * 用法（AppServiceProvider 或自动发现）：
 *   View::extend('zpte', fn ($engine) => $engine->resolver()->resolve('zpte'));
 *   View::addNamespace('default', resource_path('views/zpte'));
 * 模板文件 user.htm → View::make('user', $data) 走本引擎。
 *
 * 渲染走 ZPTE 文件编译缓存（outString）：首请求编译，后续命中产物
 * （opcache 直接受益）；watch/precompile CLI 与开发流程照常适用。
 */
class ZpteViewEngine implements EngineContract
{
    /** @var Filesystem Laravel 文件系统（视图存在性/路径归一） */
    protected $files;

    /** @var array 引擎配置（config/zpte.php） */
    protected $config;

    public function __construct(Filesystem $files, array $config = array())
    {
        $this->files = $files;
        $this->config = $config;
    }

    /**
     * Laravel 视图渲染入口：$path 是 Finder 解析出的模板绝对路径
     *
     * @param string $path 模板绝对路径
     * @param array  $data 视图数据（extract 为模板变量）
     * @return string 渲染结果
     */
    public function get($path, array $data = array())
    {
        $tplDir = dirname($path) . '/';
        $name = basename($path);

        $this->applyEngineConfig();

        // 相对路径作模板名（引擎缓存键以相对路径构造，子模板/继承照常）
        $rel = ltrim(str_replace(array($this->viewsRoot(), '\\'), array('', '/'), $path), '/');
        if ($rel !== '' && $this->files->exists($this->viewsRoot() . '/' . $rel)) {
            $name = $rel;
            $tplDir = $this->viewsRoot() . '/';
        }

        return \Zandy_Template::outString(
            $name,
            $tplDir,
            $this->cacheDir(),
            false,
            $data
        );
    }

    /** 视图根目录（config('zpte.views_path')，默认 resources/views） */
    protected function viewsRoot()
    {
        $root = $this->config['views_path'] ?? (function_exists('resource_path') ? resource_path('views') : '');
        return rtrim((string)$root, '/');
    }

    /** 编译缓存目录（默认 storage/framework/views/zpte） */
    protected function cacheDir()
    {
        $dir = $this->config['cache_path'] ?? (function_exists('storage_path') ? storage_path('framework/views/zpte') : sys_get_temp_dir() . '/zpte-cache');
        if (!$this->files->isDirectory((string)$dir)) {
            $this->files->makeDirectory((string)$dir, 0755, true);
        }
        return rtrim((string)$dir, '/') . '/';
    }

    /** 把 Laravel 侧配置翻译进引擎（默认转义/沙箱/校验开关） */
    protected function applyEngineConfig()
    {
        if (isset($this->config['default_escape'])) {
            \Zandy_Template::setDefaultEscape($this->config['default_escape']);
        }
        if (array_key_exists('validation', $this->config)) {
            \Zandy_Template::setValidationEnabled((bool)$this->config['validation']);
        }
        if (isset($this->config['sandbox']) && $this->config['sandbox']) {
            \Zandy_Template::setSiteConfValue('tpl_sandbox', true);
            if (isset($this->config['sandbox_policy']) && is_array($this->config['sandbox_policy'])) {
                \Zandy_Template::setSiteConfValue('tpl_sandbox_policy', $this->config['sandbox_policy']);
            }
        }
        // 引擎路径边界三键（tplBaseDir = 视图根的父目录——tplDir 必须位于
        // 边界内；缓存目录随配置同授）——走引擎写访问器（不直写 $GLOBALS）
        \Zandy_Template::setSiteConfValue('tplDir', $this->viewsRoot() . '/');
        \Zandy_Template::setSiteConfValue('tplBaseDir', dirname($this->viewsRoot()) . '/');
        \Zandy_Template::setSiteConfValue('tplCacheBaseDir', $this->cacheDir());
    }
}
