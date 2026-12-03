<?php

namespace Zpte\Laravel;

use Illuminate\Support\ServiceProvider;
use Illuminate\View\Engines\EngineResolver;

/**
 * Laravel 服务提供者：注册 zpte 视图引擎 + 发布配置
 *
 * 自动发现（composer.json extra.laravel.providers）或手动注册后：
 *   php artisan vendor:publish --tag=zpte-config
 *   View::addNamespace('zpte', resource_path('views/zpte'));
 */
class ZpteServiceProvider extends ServiceProvider
{
    public function register()
    {
        // 配置合并（publish 后以用户 config/zpte.php 为准）
        $this->mergeConfigFrom(__DIR__ . '/../config/zpte.php', 'zpte');

        // zpte.engine：视图引擎单例
        $this->app->singleton('zpte.engine', function ($app) {
            return new ZpteViewEngine(
                $app['files'],
                $app['config']->get('zpte', array())
            );
        });

        // zpte：门面直通引擎静态 API（render/validate/precompile 等）
        $this->app->singleton('zpte', function ($app) {
            $app['zpte.engine']; // 确保引擎配置已应用
            return new ZpteRenderer($app['config']->get('zpte', array()));
        });
    }

    public function boot()
    {
        // 视图引擎挂接：.htm / .zpte 扩展名走 ZPTE
        $this->app->resolving('view', function ($view) {
            /** @var EngineResolver $resolver */
            $resolver = $view->getEngineResolver();
            $resolver->register('zpte', function () {
                return $this->app->make('zpte.engine');
            });
            $finder = $view->getFinder();
            foreach ((array) $this->app['config']->get('zpte.extensions', array('.htm', '.zpte')) as $ext) {
                $finder->addExtension(ltrim($ext, '.'));
            }
        });

        // 配置发布
        if ($this->app->runningInConsole()) {
            $this->publishes(array(
                __DIR__ . '/../config/zpte.php' => config_path('zpte.php'),
            ), 'zpte-config');
        }
    }
}
