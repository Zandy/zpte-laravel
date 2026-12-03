<?php

/*
 * ZPTE Laravel 桥配置（vendor:publish --tag=zpte-config 后可覆盖）
 */

return array(

    // 视图根目录（View Finder 与 ZPTE 模板名解析的共同根）
    'views_path' => resource_path('views'),

    // 编译产物缓存目录（首请求编译，后续直接 include 产物 + opcache）
    'cache_path' => storage_path('framework/views/zpte'),

    // 视图扩展名（Finder 识别 + 走 ZPTE 引擎）
    'extensions' => array('.htm', '.zpte'),

    // 默认输出转义上下文（v1.18 安全默认值）：'html'|'js'|'url'|'css'|null（null=引擎默认关闭）
    // 生产环境强烈建议 'html'（XSS 兜底，详见引擎 security.md）
    'default_escape' => null,

    // 开发期结构校验（ZTE 结构诊断）：生产可 false 提速（校验成本 15~21%）
    'validation' => true,

    // 沙箱：true 开启表达式白名单面（多租户/用户可写模板必开）
    'sandbox' => false,
    'sandbox_policy' => null, // 数组配置（Zandy_Template_SandboxPolicy::fromArray 形态）
);
