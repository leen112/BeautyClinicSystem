<?php

// database/seeders/SpecialistAndServiceSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Service;
use Illuminate\Support\Facades\Hash;

class SpecialistAndServiceSeeder extends Seeder
{
    public function run()
    {
        $service1 = Service::create([
            'name' => 'Skin Cleansing',
            'price' => 40,
            'points_price' => 40,
            'duration_minutes' => 60,
            'image' => 'services/cleansing.jpg',
            'description' => 'جلسة عناية عميقة لتنظيف البشرة بفعالية، تزيل الشوائب والرؤوس السوداء، وتمنح بشرتك إشراقة ونضارة فورية.',
            'is_offer' => false,
        ]);

        $service2 = Service::create([
            'name' => 'Hair Styling',
            'price' => 100.00,
            'points_price' => 100,
            'duration_minutes' => 90,
            'image' => 'services/hair.jpg',
            'description' => 'Professional hair styling.',
            'is_offer' => false,
        ]);

        // $service3 = Service::create([
        //     'name' => 'Massage Therapy',
        //     'price' => 200.00,
        //     'image' => 'services/massage.jpg',
        //     'description' => 'Relaxing full-body massage.',
        //     'is_offer' => true,
        // ]);

        $specialist1 = User::create([
            'name' => 'Maya',
            'password' => Hash::make('password'),
            'role' => 'specialist',
            'specialist_code' => 'MAYA123',
            'bio' => 'Expert in facial treatments.',
            'age' => '1999-05-19',
            'gender' => 'female',
            'phone' => '0988123456',
        ]);

        $specialist2 = User::create([
            'name' => 'Sam',
            'password' => Hash::make('password'),
            'role' => 'specialist',
            'specialist_code' => 'SAM456',
            'bio' => 'Massage therapist with 5 years experience.',
            'age' => '1999-05-19',
            'gender' => 'male',
            'phone' => '0999988776',
        ]);

        $specialist3 = User::create([
            'name' => 'Lina',
            'password' => Hash::make('password'),
            'role' => 'specialist',
            'specialist_code' => 'LINA789',
            'bio' => 'Hair stylist and colorist.',
            'age' => '1999-05-19',
            'gender' => 'female',
            'phone' => '0933344556',
        ]);

        $specialist1->services()->attach([$service1->id]);
       // $specialist2->services()->attach([$service3->id]);
        $specialist3->services()->attach([$service2->id, $service1->id]);
    }
}
