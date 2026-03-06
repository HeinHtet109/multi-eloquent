<?php

declare(strict_types=1);

namespace Heinhtet\MultiEloquent\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class CompositeKeyJoin
{
    /**
     * @param  array<int, mixed>  $foreignKeys
     * @param  array<int, mixed>  $localKeys
     */
    public static function assertValid(array $foreignKeys, array $localKeys): void
    {
        if ($foreignKeys === [] || $localKeys === []) {
            throw new InvalidArgumentException('Composite relationship keys cannot be empty.');
        }

        if (count($foreignKeys) !== count($localKeys)) {
            throw new InvalidArgumentException('Composite relationship keys must have the same number of columns.');
        }

        foreach ($foreignKeys as $key) {
            if (! is_string($key) || $key === '') {
                throw new InvalidArgumentException('Composite foreign keys must be non-empty strings.');
            }
        }

        foreach ($localKeys as $key) {
            if (! is_string($key) || $key === '') {
                throw new InvalidArgumentException('Composite local/owner keys must be non-empty strings.');
            }
        }
    }

    /**
     * @param  array<int, mixed>  $values
     */
    public static function tupleKey(array $values): string
    {
        return json_encode($values, JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<int, string>  $keys
     * @return array<int, mixed>
     */
    public static function valuesFromModel(Model $model, array $keys): array
    {
        $values = [];

        foreach ($keys as $key) {
            $values[] = $model->getAttribute($key);
        }

        return $values;
    }

    /**
     * @param  array<int, string>  $foreignKeys
     * @param  array<int, string>  $localKeys
     */
    public static function addModelConstraints(
        Builder $query,
        Model $related,
        array $foreignKeys,
        Model $parent,
        array $localKeys
    ): void {
        $query->where(function (Builder $nested) use ($related, $foreignKeys, $parent, $localKeys): void {
            foreach ($foreignKeys as $index => $foreignKey) {
                $value = $parent->getAttribute($localKeys[$index]);
                $column = $related->qualifyColumn($foreignKey);

                if ($value === null) {
                    $nested->whereNull($column);
                } else {
                    $nested->where($column, '=', $value);
                }
            }
        });
    }

    /**
     * @param  array<int, string>  $qualifiedColumns
     * @param  array<int, array<int, mixed>>  $tuples
     */
    public static function addTupleWhere(Builder $query, array $qualifiedColumns, array $tuples): void
    {
        if ($tuples === []) {
            $query->whereRaw('0 = 1');

            return;
        }

        $query->where(function (Builder $outer) use ($qualifiedColumns, $tuples): void {
            foreach ($tuples as $tuple) {
                $outer->orWhere(function (Builder $inner) use ($qualifiedColumns, $tuple): void {
                    foreach ($qualifiedColumns as $index => $column) {
                        $value = $tuple[$index] ?? null;

                        if ($value === null) {
                            $inner->whereNull($column);
                        } else {
                            $inner->where($column, '=', $value);
                        }
                    }
                });
            }
        });
    }

    /**
     * @param  Collection<int, Model>  $models
     * @param  array<int, string>  $keys
     * @return array<int, array<int, mixed>>
     */
    public static function uniqueTuplesFromModels(Collection $models, array $keys): array
    {
        $unique = [];

        foreach ($models as $model) {
            $tuple = self::valuesFromModel($model, $keys);
            $unique[self::tupleKey($tuple)] = $tuple;
        }

        return array_values($unique);
    }
}
