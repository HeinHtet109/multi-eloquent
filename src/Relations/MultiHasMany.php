<?php

declare(strict_types=1);

namespace Heinhtet\MultiEloquent\Relations;

use Heinhtet\MultiEloquent\Support\CompositeKeyJoin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MultiHasMany extends HasMany
{
    /** @var array<int, string> */
    protected array $foreignKeys;

    /** @var array<int, string> */
    protected array $localKeys;

    /**
     * @param  array<int, string>  $foreignKeys
     * @param  array<int, string>  $localKeys
     */
    public function __construct(Builder $query, Model $parent, array $foreignKeys, array $localKeys)
    {
        CompositeKeyJoin::assertValid($foreignKeys, $localKeys);

        $this->foreignKeys = $foreignKeys;
        $this->localKeys = $localKeys;

        parent::__construct($query, $parent, $foreignKeys[0], $localKeys[0]);
    }

    public function addConstraints(): void
    {
        if (static::$constraints) {
            CompositeKeyJoin::addModelConstraints(
                $this->query,
                $this->related,
                $this->foreignKeys,
                $this->parent,
                $this->localKeys
            );
        }
    }

    /**
     * @param  array<int, Model>  $models
     */
    public function addEagerConstraints(array $models): void
    {
        $tuples = CompositeKeyJoin::uniqueTuplesFromModels(new Collection($models), $this->localKeys);

        $qualifiedForeignKeys = array_map(
            fn (string $foreignKey): string => $this->related->qualifyColumn($foreignKey),
            $this->foreignKeys
        );

        CompositeKeyJoin::addTupleWhere($this->query, $qualifiedForeignKeys, $tuples);
    }

    /**
     * @param  array<int, Model>  $models
     */
    public function initRelation(array $models, $relation)
    {
        foreach ($models as $model) {
            $model->setRelation($relation, $this->related->newCollection());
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
                CompositeKeyJoin::valuesFromModel($result, $this->foreignKeys)
            )][] = $result;
        }

        foreach ($models as $model) {
            $key = CompositeKeyJoin::tupleKey(
                CompositeKeyJoin::valuesFromModel($model, $this->localKeys)
            );

            $model->setRelation($relation, $this->related->newCollection($dictionary[$key] ?? []));
        }

        return $models;
    }

    public function getResults()
    {
        return $this->query->get();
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

        foreach ($this->foreignKeys as $index => $foreignKey) {
            $left = $query->getModel()->qualifyColumn($foreignKey);
            $right = $parentQuery->getModel()->qualifyColumn($this->localKeys[$index]);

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

        $query->from($query->getModel()->getTable().' as '.$tableAlias);
        $query->getModel()->setTable($tableAlias);
        $query->select($columns);

        foreach ($this->foreignKeys as $index => $foreignKey) {
            $left = $tableAlias.'.'.$foreignKey;
            $right = $parentQuery->getModel()->qualifyColumn($this->localKeys[$index]);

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
    public function getLocalKeys(): array
    {
        return $this->localKeys;
    }
}
