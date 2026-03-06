<?php

declare(strict_types=1);

namespace Heinhtet\MultiEloquent\Tests;

use Heinhtet\MultiEloquent\Tests\Fixtures\A;

class WhereHasTest extends TestCase
{
    public function test_where_has_uses_composite_relationship_constraints(): void
    {
        $this->seedData();

        $data = A::whereHas('bs', function ($query): void {
            $query->where('status', 'active');
        })->orderBy('id')->pluck('id')->all();

        $this->assertSame([1, 2, 3, 4], $data);
    }

    public function test_has_and_doesnt_have_work_with_composite_keys(): void
    {
        $this->seedData();

        $data = A::has('bs')->orderBy('id')->pluck('id')->all();
        $this->assertSame([1, 2, 3, 4], $data);

        $data = A::doesntHave('bs')->orderBy('id')->pluck('id')->all();
        $this->assertSame([], $data);
    }
}
