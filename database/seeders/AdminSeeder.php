<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        Admin::updateOrCreate(
            ['email' => 'admin@pelitahati.sch.id'],
            [
                'name' => 'Admin Pelita Hati',
                'password' => env('ADMIN_SEED_PASSWORD', 'password123'),
            ]
        );
    }
}
