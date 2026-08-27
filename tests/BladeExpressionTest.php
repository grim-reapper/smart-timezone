<?php

namespace ImranAli\SmartTimezone\Tests;

use ImranAli\SmartTimezone\Support\BladeExpression;
use PHPUnit\Framework\TestCase as BaseTestCase;

class BladeExpressionTest extends BaseTestCase
{
    public function test_splits_date_and_format(): void
    {
        $this->assertSame(
            ['$post->created_at', "'d M Y, g:i A'"],
            BladeExpression::splitFirstArgument("\$post->created_at, 'd M Y, g:i A'")
        );
    }

    public function test_keeps_commas_inside_function_calls(): void
    {
        $this->assertSame(
            ["data_get(\$x, 'a')", null],
            BladeExpression::splitFirstArgument("data_get(\$x, 'a')")
        );
    }

    public function test_keeps_commas_inside_arrays(): void
    {
        $this->assertSame(
            ["\$items['a,b']", "'Y-m-d'"],
            BladeExpression::splitFirstArgument("\$items['a,b'], 'Y-m-d'")
        );
    }

    public function test_single_argument(): void
    {
        $this->assertSame(['$date', null], BladeExpression::splitFirstArgument('$date'));
    }
}
