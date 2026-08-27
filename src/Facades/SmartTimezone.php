<?php

namespace ImranAli\SmartTimezone\Facades;

use Illuminate\Support\Facades\Facade;
use ImranAli\SmartTimezone\Helpers\TimezoneHelper;

/**
 * @method static string current()
 * @method static \Carbon\Carbon|null toUserTimezone(mixed $date)
 * @method static string format(mixed $date, string $format)
 * @method static \Carbon\Carbon parseFromStorage(mixed $value)
 *
 * @see TimezoneHelper
 */
class SmartTimezone extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'smart-timezone';
    }
}
