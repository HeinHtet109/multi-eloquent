<?php

declare(strict_types=1);

namespace Heinhtet\MultiEloquent\Tests\Fixtures;

use Heinhtet\MultiEloquent\MultiEloquent;
use Illuminate\Database\Eloquent\Model;

class A extends Model
{
    use MultiEloquent;

    public $timestamps = false;

    protected $table = 'hearings';

    protected $guarded = [];

    public function bs()
    {
        return $this->hasMany(
            B::class,
            ['example_key_one', 'example_key_two'],
            ['example_key_one', 'example_key_two']
        );
    }
}
