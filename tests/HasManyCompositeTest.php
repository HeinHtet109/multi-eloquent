<?php

declare(strict_types=1);

namespace Heinhtet\MultiEloquent\Tests;

use Heinhtet\MultiEloquent\Tests\Fixtures\A;

class HasManyCompositeTest extends TestCase
{
    public function test_lazy_loading_has_many_with_composite_keys(): void
    {
        $this->seedData();

        $data = A::findOrFail(1);
        $data = $data->bs;

        $this->assertCount(2, $data);
        $this->assertSame(['Example A', 'Example B'], $data->pluck('example_name')->sort()->values()->all());
    }

    public function test_null_composite_keys_are_handled_with_is_null_constraints(): void
    {
        $this->seedData();

        $data = A::findOrFail(4);
        $data = $data->bs;

        $this->assertCount(1, $data);
        $this->assertSame('Example E', $data->first()->example_name);
    }
}
