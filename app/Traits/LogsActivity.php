<?php

namespace App\Traits;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

trait LogsActivity
{
    /**
     * Log when a model is created.
     */
    protected static function bootLogsActivity(): void
    {
        static::created(function (Model $model) {
            ActivityLog::log('created', $model);
        });

        static::updated(function (Model $model) {
            $dirty = $model->getDirty();
            // Don't log updated_at changes
            unset($dirty['updated_at']);

            if (!empty($dirty)) {
                ActivityLog::log('updated', $model, [
                    'old' => array_intersect_key($model->getOriginal(), $dirty),
                    'new' => $dirty,
                ]);
            }
        });

        static::deleted(function (Model $model) {
            ActivityLog::log('deleted', $model);
        });
    }
}
