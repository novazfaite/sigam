<?php
namespace app\Classes;
use Illuminate\Support\Facades\Facade;

class ToolsFacede extends Facade{
    protected static function getFacadeAccessor()
    {
        return 'tools';
    }
}
