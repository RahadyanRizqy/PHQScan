<?php

namespace Database\Seeders;

use App\Models\SchoolClass;
use Illuminate\Database\Seeder;

class SchoolClassSeeder extends Seeder
{
    public function run(): void
    {
        $classes = [
            ['class_name' => '1A', 'class_code' => 'PHQ-1A-7429K1'],
            ['class_name' => '1B', 'class_code' => 'PHQ-1B-3851M2'],
            ['class_name' => '1C', 'class_code' => 'PHQ-1C-9164P3'],
            ['class_name' => '2A', 'class_code' => 'PHQ-2A-5287R4'],
            ['class_name' => '2B', 'class_code' => 'PHQ-2B-6390T5'],
            ['class_name' => '3A', 'class_code' => 'PHQ-3A-2748W6'],
            ['class_name' => '3B', 'class_code' => 'PHQ-3B-8513X7'],
            ['class_name' => '3C', 'class_code' => 'PHQ-3C-4902Y8'],
            ['class_name' => '4A', 'class_code' => 'PHQ-4A-1637Z9'],
            ['class_name' => '4B', 'class_code' => 'PHQ-4B-7054B1'],
            ['class_name' => '5A', 'class_code' => 'PHQ-5A-8329C2'],
            ['class_name' => '5B', 'class_code' => 'PHQ-5B-4196D3'],
            ['class_name' => '6A', 'class_code' => 'PHQ-6A-9541E4'],
            ['class_name' => '6B', 'class_code' => 'PHQ-6B-2873F5'],
        ];

        foreach ($classes as $item) {
            SchoolClass::updateOrCreate(
                ['class_name' => $item['class_name']],
                ['class_code' => $item['class_code']]
            );
        }
    }
}
