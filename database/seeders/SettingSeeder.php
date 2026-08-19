<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'social_facebook' => '',
            'social_x' => '',
            'social_tiktok' => '',
            'social_linkedin' => '',
            'social_github' => '',
            'social_youtube' => '',
            'site_name' => 'NUWESOFT Engineering',
            'site_tagline' => 'Ingeniería de software de nueva generación',
            'site_email' => 'hello@nuwesoft.com',
            'site_description' => 'Desarrollo fullstack, cloud, automatización y frontend premium.',
        ];

        foreach ($defaults as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
