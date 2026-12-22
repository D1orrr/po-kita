<?php

namespace App\Models\Concerns;

use App\Models\OldLink;
use Illuminate\Database\Eloquent\Model;

/**
 * Keeps links that were already shared working after the slug changes: the old slug still finds the model,
 * and RedirectOldLinks sends the visitor on to the new address.
 *
 * @phpstan-require-extends Model
 */
trait KeepsOldLinks
{
    protected static function bootKeepsOldLinks(): void
    {
        static::updating(function (self $model): void {
            if (! $model->isDirty('slug')) {
                return;
            }

            $key = $model->getForeignKey();

            // Going back to an earlier link makes it the current one again.
            OldLink::query()->where($key, $model->getKey())->where('slug', $model->slug)->delete();
            OldLink::query()->create(['slug' => $model->getOriginal('slug'), $key => $model->getKey()]);
        });
    }

    /**
     * @param  mixed  $value
     * @param  string|null  $field
     */
    public function resolveRouteBinding($value, $field = null): ?Model
    {
        $model = parent::resolveRouteBinding($value, $field);

        if ($model !== null || $field !== 'slug') {
            return $model;
        }

        $old = OldLink::query()->where('slug', $value)->whereNotNull($this->getForeignKey())->first();

        return $old === null ? null : static::query()->whereKey($old->getAttribute($this->getForeignKey()))->first();
    }
}
