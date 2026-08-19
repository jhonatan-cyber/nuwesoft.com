<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function get(string $key, ?string $default = null): ?string
    {
        try {
            $settings = Cache::remember('settings_all', 3600, function () {
                return static::pluck('value', 'key')->toArray();
            });
        } catch (\Exception $e) {
            return $default;
        }

        return $settings[$key] ?? $default;
    }

    public static function set(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('settings_all');
    }

    public static function getSocialLinks(): array
    {
        return [
            'facebook' => static::get('social_facebook', ''),
            'x' => static::get('social_x', ''),
            'tiktok' => static::get('social_tiktok', ''),
            'linkedin' => static::get('social_linkedin', ''),
            'github' => static::get('social_github', ''),
            'youtube' => static::get('social_youtube', ''),
        ];
    }

    public static function getSiteConfig(): array
    {
        return [
            'site_name' => static::get('site_name', 'NUWESOFT Engineering'),
            'site_tagline' => static::get('site_tagline', 'Ingeniería de software de nueva generación'),
            'site_email' => static::get('site_email', 'hello@nuwesoft.com'),
            'site_description' => static::get('site_description', 'Desarrollo fullstack, cloud, automatización y frontend premium.'),
        ];
    }
}
