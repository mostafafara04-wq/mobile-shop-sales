<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use Faker\Factory as Faker;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create();

        for ($i = 1; $i <= 5000; $i++) {
            Product::create([
                'code' => mt_rand(1000, 99999), // رقم عشوائي
                'name' => $faker->words(3, true),
                'category' => $faker->randomElement(['موبايل', 'تابلت', 'اكسسوار', 'شاحن', 'سماعة']),
                'price' => $faker->randomFloat(2, 50, 5000),
                'stock' => $faker->numberBetween(0, 200),
            ]);
        }
    }
}
