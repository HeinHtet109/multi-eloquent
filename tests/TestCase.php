<?php

declare(strict_types=1);

namespace Heinhtet\MultiEloquent\Tests;

use Heinhtet\MultiEloquent\Tests\Fixtures\A;
use Heinhtet\MultiEloquent\Tests\Fixtures\B;
use Illuminate\Database\Capsule\Manager as Capsule;
use PHPUnit\Framework\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected static bool $bootstrapped = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootDatabase();
        $this->migrate();
    }

    protected function bootDatabase(): void
    {
        if (self::$bootstrapped) {
            return;
        }

        $capsule = new Capsule();

        $capsule->addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        $capsule->setAsGlobal();
        $capsule->bootEloquent();

        self::$bootstrapped = true;
    }

    protected function migrate(): void
    {
        $schema = Capsule::schema();

        $schema->dropIfExists('court_judge_assignments');
        $schema->dropIfExists('hearings');

        $schema->create('hearings', function ($table): void {
            $table->increments('id');
            $table->unsignedInteger('example_key_one')->nullable();
            $table->string('example_key_two')->nullable();
            $table->string('title')->nullable();
        });

        $schema->create('court_judge_assignments', function ($table): void {
            $table->increments('id');
            $table->unsignedInteger('example_key_one')->nullable();
            $table->string('example_key_two')->nullable();
            $table->string('status')->nullable();
            $table->string('example_name')->nullable();
        });
    }

    protected function seedData(): void
    {
        A::insert([
            ['id' => 1, 'example_key_one' => 10, 'example_key_two' => '2026-01-10', 'title' => 'A'],
            ['id' => 2, 'example_key_one' => 10, 'example_key_two' => '2026-01-11', 'title' => 'B'],
            ['id' => 3, 'example_key_one' => 20, 'example_key_two' => '2026-01-10', 'title' => 'C'],
            ['id' => 4, 'example_key_one' => null, 'example_key_two' => null, 'title' => 'Null Keys'],
        ]);

        B::insert([
            ['id' => 1, 'example_key_one' => 10, 'example_key_two' => '2026-01-10', 'status' => 'active', 'example_name' => 'Example A'],
            ['id' => 2, 'example_key_one' => 10, 'example_key_two' => '2026-01-10', 'status' => 'inactive', 'example_name' => 'Example B'],
            ['id' => 3, 'example_key_one' => 10, 'example_key_two' => '2026-01-11', 'status' => 'active', 'example_name' => 'Example C'],
            ['id' => 4, 'example_key_one' => 20, 'example_key_two' => '2026-01-10', 'status' => 'active', 'example_name' => 'Example D'],
            ['id' => 5, 'example_key_one' => null, 'example_key_two' => null, 'status' => 'active', 'example_name' => 'Example E'],
        ]);
    }
}
