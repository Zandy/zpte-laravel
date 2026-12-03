<?php

namespace Zpte\Laravel;

use Illuminate\Support\Facades\Facade;

/**
 * 门面：Zpte::render(...) / Zpte::validate(...)
 *
 * @method static string render(string $template, array $data = array())
 * @method static array|true validate(string $template)
 *
 * @see ZpteRenderer
 */
class ZpteFacade extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'zpte';
    }
}
