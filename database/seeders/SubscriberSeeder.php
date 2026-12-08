<?php

namespace Database\Seeders;

use App\Models\Subscriber;
use Illuminate\Database\Seeder;

class SubscriberSeeder extends Seeder
{
    public function run(): void
    {
        $subscribers = [
            ['email' => 'newsletter@example.com', 'is_active' => true],
            ['email' => 'dev@startup.cl', 'is_active' => true],
            ['email' => 'marketing@corp.com', 'is_active' => true],
            ['email' => 'cto@fintech.io', 'is_active' => true],
            ['email' => 'former@example.com', 'is_active' => false],
        ];

        foreach ($subscribers as $subscriber) {
            Subscriber::create($subscriber);
        }
    }
}
