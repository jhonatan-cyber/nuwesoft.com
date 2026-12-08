<?php

namespace Database\Seeders;

use App\Models\ContactMessage;
use Illuminate\Database\Seeder;

class ContactMessageSeeder extends Seeder
{
    public function run(): void
    {
        $messages = [
            ['name' => 'Pedro Alvarez', 'email' => 'pedro@startup.cl', 'message' => 'We need a custom e-commerce platform. Can you handle the full stack including payments?', 'is_read' => false],
            ['name' => 'Ana Torres', 'email' => 'ana.torres@corp.com', 'message' => 'Looking for a team to modernize our internal dashboard. React to Vue migration.', 'is_read' => true],
            ['name' => 'Diego Ramirez', 'email' => 'diego@fintech.io', 'message' => 'Need a secure API for our mobile banking app. SOC2 compliance required.', 'is_read' => false],
            ['name' => 'Sofia Herrera', 'email' => 'sofia@agency.co', 'message' => 'Do you offer white-label development services? We have 3 clients needing web apps.', 'is_read' => true],
            ['name' => 'Martín López', 'email' => 'martin@logistics.com', 'message' => 'Our warehouse management system needs a complete overhaul. Real-time tracking is critical.', 'is_read' => false],
        ];

        foreach ($messages as $message) {
            ContactMessage::create($message);
        }
    }
}
