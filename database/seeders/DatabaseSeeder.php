<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
<<<<<<< HEAD
use App\Models\RubricTemplate;
use App\Models\EmsType;
use App\Models\RubricScore;
use App\Models\ApiEms;
=======
>>>>>>> production

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();
        $category = [
            'Gia đình', 'Văn hóa', 'Sở thích', 'Tài chính'
        ];
        foreach($category as $value)
        {
            Category::create(['name' => $value]);
        }

<<<<<<< HEAD
        User::create([
            'name' => 'admin',
            'email' => 'admin1@admin.com',
            'password' =>  Hash::make(123456),
=======
        // Token rules (points) - safe to call repeatedly (updateOrCreate)
        $this->call([
            TokenRuleSeeder::class,
>>>>>>> production
        ]);
        // RubricTemplate::truncate();
        // EmsType::truncate();
        // ApiEms::truncate();
        // RubricScore::truncate();

        // $this->call([
        //     RubricTemplatesSeeder::class,
        //     EmsTypeSeeder::class,
        //     ApiEmsSeeder::class,
        //     // ApiMoodleSeeder::class,
        //     RubricScoreSeeder::class,
        //     CoursesSeeder::class
        // ]);
    }
}
