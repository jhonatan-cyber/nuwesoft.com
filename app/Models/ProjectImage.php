<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectImage extends Model
{
    use HasUlids;

    protected $fillable = [
        'project_id',
        'image_url',
        'public_id',
        'order_index',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
