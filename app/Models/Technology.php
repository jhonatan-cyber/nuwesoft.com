<?php

namespace App\Models;

use App\Traits\LogActivity;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @property string $id
 * @property string $name
 * @property string $logo_url
 * @property string $logo_public_id
 * @property string $category
 * @property bool $is_active
 * @property bool $invert_dark
 * @property string|null $optimized_logo_url
 */
#[TypeScript]
class Technology extends Model
{
    use HasFactory, HasUlids, LogActivity;

    protected $fillable = [
        'name',
        'logo_url',
        'logo_public_id',
        'category',
        'is_active',
        'invert_dark',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'invert_dark' => 'boolean',
    ];

    protected $appends = [
        'optimized_logo_url',
    ];

    public function projects()
    {
        return $this->belongsToMany(Project::class)->using(ProjectTechnology::class);
    }

    // boot() logic moved to TechnologyObserver

    protected function optimizedLogoUrl(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            get: fn () => $this->optimizeCloudinaryUrl($this->logo_url)
        );
    }

    private function optimizeCloudinaryUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        if (! str_contains($url, 'res.cloudinary.com')) {
            return $url;
        }

        return str_replace('/upload/', '/upload/f_auto,q_auto/', $url);
    }
}
