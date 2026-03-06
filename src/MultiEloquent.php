<?php

declare(strict_types=1);

namespace Heinhtet\MultiEloquent;

use Heinhtet\MultiEloquent\Relations\MultiBelongsTo;
use Heinhtet\MultiEloquent\Relations\MultiHasMany;
use Heinhtet\MultiEloquent\Relations\MultiHasOne;
use Heinhtet\MultiEloquent\Support\CompositeKeyJoin;

trait MultiEloquent
{
    /**
     * @param  string|array<int, string>|null  $foreignKey
     * @param  string|array<int, string>|null  $localKey
     */
    public function hasMany($related, $foreignKey = null, $localKey = null)
    {
        if (is_array($foreignKey) || is_array($localKey)) {
            $foreignKeys = is_array($foreignKey) ? array_values($foreignKey) : [$foreignKey];
            $localKeys = is_array($localKey) ? array_values($localKey) : [$localKey];

            CompositeKeyJoin::assertValid($foreignKeys, $localKeys);

            return new MultiHasMany(
                $this->newRelatedInstance($related)->newQuery(),
                $this,
                $foreignKeys,
                $localKeys
            );
        }

        return parent::hasMany($related, $foreignKey, $localKey);
    }

    /**
     * @param  string|array<int, string>|null  $foreignKey
     * @param  string|array<int, string>|null  $localKey
     */
    public function hasOne($related, $foreignKey = null, $localKey = null)
    {
        if (is_array($foreignKey) || is_array($localKey)) {
            $foreignKeys = is_array($foreignKey) ? array_values($foreignKey) : [$foreignKey];
            $localKeys = is_array($localKey) ? array_values($localKey) : [$localKey];

            CompositeKeyJoin::assertValid($foreignKeys, $localKeys);

            return new MultiHasOne(
                $this->newRelatedInstance($related)->newQuery(),
                $this,
                $foreignKeys,
                $localKeys
            );
        }

        return parent::hasOne($related, $foreignKey, $localKey);
    }

    /**
     * @param  string|array<int, string>|null  $foreignKey
     * @param  string|array<int, string>|null  $ownerKey
     */
    public function belongsTo($related, $foreignKey = null, $ownerKey = null, $relation = null)
    {
        if (is_array($foreignKey) || is_array($ownerKey)) {
            $foreignKeys = is_array($foreignKey) ? array_values($foreignKey) : [$foreignKey];
            $ownerKeys = is_array($ownerKey) ? array_values($ownerKey) : [$ownerKey];

            CompositeKeyJoin::assertValid($foreignKeys, $ownerKeys);

            if ($relation === null) {
                $relation = $this->guessBelongsToRelation();
            }

            return new MultiBelongsTo(
                $this->newRelatedInstance($related)->newQuery(),
                $this,
                $foreignKeys,
                $ownerKeys,
                $relation
            );
        }

        return parent::belongsTo($related, $foreignKey, $ownerKey, $relation);
    }
}
