<?php

declare(strict_types=1);

namespace Heinhtet\MultiEloquent\Tests;

use Heinhtet\MultiEloquent\Tests\Fixtures\B;

class BelongsToCompositeTest extends TestCase
{
    public function test_lazy_loading_belongs_to_with_composite_keys(): void
    {
        $this->seedData();

        $data = B::findOrFail(3);

        $this->assertNotNull($data->a);
        $this->assertSame(2, $data->a->id);
        $this->assertSame('B', $data->a->title);
    }

    public function test_eager_loading_belongs_to_with_composite_keys(): void
    {
        $this->seedData();

        $data = B::with('a')->orderBy('id')->get();

        $this->assertSame(1, $data[0]->a->id);
        $this->assertSame(1, $data[1]->a->id);
        $this->assertSame(2, $data[2]->a->id);
        $this->assertSame(3, $data[3]->a->id);
        $this->assertSame(4, $data[4]->a->id);
    }
}
