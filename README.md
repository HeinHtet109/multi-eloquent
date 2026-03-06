# heinhtet/multi-eloquent

Laravel-compatible Eloquent extension for composite-key relationships.

## Features

- Composite-key `hasMany`, `hasOne`, `belongsTo`
- Works with lazy loading
- Works with eager loading via `with()`
- Works with `has()`, `whereHas()`, `doesntHave()`
- Works with `withCount()` and `exists()` queries
- Keeps native Eloquent behavior for non-array (single-key) relationships

## Requirements

- PHP 8.1+
- Laravel 10 / 11 / 12

## Installation

```bash
composer require heinhtet/multi-eloquent
```

## Usage

```php
<?php

namespace App\Models;

use Heinhtet\MultiEloquent\MultiEloquent;
use Illuminate\Database\Eloquent\Model;

class A extends Model
{
    use MultiEloquent;

    public function bs()
    {
        return $this->hasMany(
            B::class,
            ['example_key_one', 'example_key_two'],
            ['example_key_one', 'example_key_two']
        );
    }
}
```

### Supported relationships

```php
// hasMany
return $this->hasMany(B::class, ['fk1', 'fk2'], ['lk1', 'lk2']);

// hasOne
return $this->hasOne(Profile::class, ['user_id', 'tenant_id'], ['id', 'tenant_id']);

// belongsTo
return $this->belongsTo(User::class, ['user_id', 'tenant_id'], ['id', 'tenant_id']);
```

## Query builder compatibility

```php
A::with('bs')->get();

A::whereHas('bs', function ($q) {
    $q->where('status', 'active');
})->get();

A::has('bs')->get();
A::doesntHave('bs')->get();

A::withCount('bs')->get();

A::whereHas('bs')->exists();
```

## How it works

For composite keys, constraints are generated per key pair.

Example:

- Foreign keys: `['example_key_one', 'example_key_two']`
- Local keys: `['example_key_one', 'example_key_two']`

The relationship applies:

```sql
where a.example_key_one = b.example_key_one
  and a.example_key_two = b.example_key_two
```

Null values are handled using `IS NULL` constraints.

## Testing

```bash
composer test
```

Included tests:

- `tests/HasManyCompositeTest.php`
- `tests/BelongsToCompositeTest.php`
- `tests/WhereHasTest.php`
- `tests/EagerLoadingTest.php`
