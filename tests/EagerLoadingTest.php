<?php

declare(strict_types=1);

namespace Heinhtet\MultiEloquent\Tests;

use Heinhtet\MultiEloquent\Tests\Fixtures\A;

class EagerLoadingTest extends TestCase
{
    public function test_with_eager_loading_matches_related_models_by_composite_keys(): void
    {
        $this->seedData();

        $data = A::with('bs')->orderBy('id')->get();

        $this->assertCount(2, $data[0]->bs);
        $this->assertCount(1, $data[1]->bs);
        $this->assertCount(1, $data[2]->bs);
        $this->assertCount(1, $data[3]->bs);
    }

    public function test_with_count_and_exists_queries_work_with_composite_relation(): void
    {
        $this->seedData();

        $data = A::withCount('bs')->orderBy('id')->get();

        $this->assertSame(2, $data[0]->bs_count);
        $this->assertSame(1, $data[1]->bs_count);
        $this->assertSame(1, $data[2]->bs_count);
        $this->assertSame(1, $data[3]->bs_count);

        $this->assertTrue(A::whereHas('bs')->exists());
        $this->assertFalse(A::whereHas('bs', function ($query): void {
            $query->where('status', 'missing');
        })->exists());
    }
}
