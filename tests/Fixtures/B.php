<?php

declare(strict_types=1);

namespace Heinhtet\MultiEloquent\Tests\Fixtures;

use Heinhtet\MultiEloquent\MultiEloquent;
use Illuminate\Database\Eloquent\Model;

class B extends Model
{
    use MultiEloquent;

    public $timestamps = false;

    protected $table = 'court_judge_assignments';

    protected $guarded = [];

    public function a()
    {
        return $this->belongsTo(
            A::class,
            ['example_key_one', 'example_key_two'],
            ['example_key_one', 'example_key_two']
        );
    }
}
