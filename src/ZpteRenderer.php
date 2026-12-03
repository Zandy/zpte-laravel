<?php

namespace Zpte\Laravel;

/**
 * 编程式渲染入口（View::make 之外的直通面）
 *
 * 用法（控制器/闭包中）：
 *   app('zpte')->render('emails/welcome.htm', ['user' => $u]);
 *   app('zpte')->validate('pages/about.htm');
 *
 * render 走与视图引擎同一渲染路径（编译缓存/outString）；
 * validate/validateDetailed 转发引擎结构诊断 API。
 */
class ZpteRenderer
{
    /** @var array */
    protected $config;

    public function __construct(array $config = array())
    {
        $this->config = $config;
        $this->applyEngineConfig();
    }

    /** 渲染模板（相对 views_path） */
    public function render($template, array $data = array())
    {
        $root = rtrim($this->viewsPath(), '/');
        return \Zandy_Template::outString($template, $root . '/', $this->cachePath(), false, $data);
    }

    /** 结构校验：返回 true / 错误消息数组（ZTE 码分类） */
    public function validate($template)
    {
        $errors = \Zandy_Template::validateDetailed($template);
        return empty($errors) ? true : $errors;
    }

    protected function viewsPath()
    {
        return $this->config['views_path'] ?? (function_exists('resource_path') ? resource_path('views') : '');
    }

    protected function cachePath()
    {
        $dir = $this->config['cache_path'] ?? (function_exists('storage_path') ? storage_path('framework/views/zpte') : sys_get_temp_dir() . '/zpte-cache');
        if (!is_dir((string)$dir)) {
            @mkdir((string)$dir, 0755, true);
        }
        return rtrim((string)$dir, '/') . '/';
    }

    protected function applyEngineConfig()
    {
        if (isset($this->config['default_escape'])) {
            \Zandy_Template::setDefaultEscape($this->config['default_escape']);
        }
        if (array_key_exists('validation', $this->config)) {
            \Zandy_Template::setValidationEnabled((bool)$this->config['validation']);
        }
    }
}
