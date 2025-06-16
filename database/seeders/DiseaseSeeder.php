<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Disease;

class DiseaseSeeder extends Seeder
{
    public function run()
    {
        $diseases = [
            'حب الشباب',
            'الصدفية',
            'الأكزيما',
            'التهاب الجلد الدهني',
            'البهاق',
        ];

        foreach ($diseases as $name) {
            Disease::create(['name' => $name]);
        }
    }
}

