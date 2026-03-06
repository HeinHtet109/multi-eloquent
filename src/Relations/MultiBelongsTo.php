<?php

declare(strict_types=1);

namespace Heinhtet\MultiEloquent\Relations;

use Heinhtet\MultiEloquent\Support\CompositeKeyJoin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MultiBelongsTo extends BelongsTo
{
    /** @var array<int, string> */
    protected array $foreignKeys;

    /** @var array<int, string> */
    protected array $ownerKeys;

    /**
     * @param  array<int, string>  $foreignKeys
     * @param  array<int, string>  $ownerKeys
     */
    public function __construct(Builder $query, Model $child, array $foreignKeys, array $ownerKeys, string $relationName)
    {
        CompositeKeyJoin::assertValid($foreignKeys, $ownerKeys);

        $this->foreignKeys = $foreignKeys;
        $this->ownerKeys = $ownerKeys;

        parent::__construct($query, $child, $foreignKeys[0], $ownerKeys[0], $relationName);
    }

    public function addConstraints(): void
    {
        if (static::$constraints) {
            $this->query->where(function (Builder $nested): void {
                foreach ($this->ownerKeys as $index => $ownerKey) {
                    $value = $this->child->getAttribute($this->foreignKeys[$index]);
                    $column = $this->related->qualifyColumn($ownerKey);

                    if ($value === null) {
                        $nested->whereNull($column);
                    } else {
                        $nested->where($column, '=', $value);
                    }
                }
            });
        }
    }

    /**
     * @param  array<int, Model>  $models
     */
    public function addEagerConstraints(array $models): void
    {
        $tuples = CompositeKeyJoin::uniqueTuplesFromModels(new Collection($models), $this->foreignKeys);

        $qualifiedOwnerKeys = array_map(
            fn (string $ownerKey): string => $this->related->qualifyColumn($ownerKey),
            $this->ownerKeys
        );

        CompositeKeyJoin::addTupleWhere($this->query, $qualifiedOwnerKeys, $tuples);
    }

    /**
     * @param  array<int, Model>  $models
     */
    public function initRelation(array $models, $relation)
    {
        foreach ($models as $model) {
            $model->setRelation($relation, $this->getDefaultFor($model));
        }

        return $models;
    }

    /**
     * @param  array<int, Model>  $models
     */
    public function match(array $models, Collection $results, $relation)
    {
        $dictionary = [];

        foreach ($results as $result) {
            $dictionary[CompositeKeyJoin::tupleKey(
                CompositeKeyJoin::valuesFromModel($result, $this->ownerKeys)
            )] = $result;
        }

        foreach ($models as $model) {
            $key = CompositeKeyJoin::tupleKey(
                CompositeKeyJoin::valuesFromModel($model, $this->foreignKeys)
            );

            $model->setRelation($relation, $dictionary[$key] ?? $this->getDefaultFor($model));
        }

        return $models;
    }

    public function getResults()
    {
        return $this->query->first() ?: $this->getDefaultFor($this->child);
    }

    /**
     * @param  array<int, mixed>  $columns
     */
    public function getRelationExistenceQuery(Builder $query, Builder $parentQuery, $columns = ['*'])
    {
        if ($query->getQuery()->from === $parentQuery->getQuery()->from) {
            return $this->getRelationExistenceQueryForSelfRelation($query, $parentQuery, $columns);
        }

        $query->select($columns);

        foreach ($this->ownerKeys as $index => $ownerKey) {
            $left = $query->getModel()->qualifyColumn($ownerKey);
            $right = $parentQuery->getModel()->qualifyColumn($this->foreignKeys[$index]);

            $query->where(function (Builder $nested) use ($left, $right): void {
                $nested->whereColumn($left, '=', $right)
                    ->orWhere(function (Builder $nullMatch) use ($left, $right): void {
                        $nullMatch->whereNull($left)->whereNull($right);
                    });
            });
        }

        return $query;
    }

    /**
     * @param  array<int, mixed>  $columns
     */
    public function getRelationExistenceQueryForSelfRelation(Builder $query, Builder $parentQuery, $columns = ['*'])
    {
        $tableAlias = $this->getRelationCountHash();

        $query->select($columns)->from($query->getModel()->getTable().' as '.$tableAlias);
        $query->getModel()->setTable($tableAlias);

        foreach ($this->ownerKeys as $index => $ownerKey) {
            $left = $tableAlias.'.'.$ownerKey;
            $right = $parentQuery->getModel()->qualifyColumn($this->foreignKeys[$index]);

            $query->where(function (Builder $nested) use ($left, $right): void {
                $nested->whereColumn($left, '=', $right)
                    ->orWhere(function (Builder $nullMatch) use ($left, $right): void {
                        $nullMatch->whereNull($left)->whereNull($right);
                    });
            });
        }

        return $query;
    }

    /**
     * @return array<int, string>
     */
    public function getForeignKeys(): array
    {
        return $this->foreignKeys;
    }

    /**
     * @return array<int, string>
     */
    public function getOwnerKeys(): array
    {
        return $this->ownerKeys;
    }
}
