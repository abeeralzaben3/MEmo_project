<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Activity;
use App\Models\LearningDomain;
use App\Models\User;
use Illuminate\Support\Str;

class DashboardDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        for ($number = 1; $number <= 3; $number++) {
            User::firstOrCreate(
                ['email' => "demo-parent-{$number}@memo.test"],
                [
                    'full_name' => "Demo Parent {$number}",
                    'username' => "demo_parent_{$number}",
                    'password' => Str::random(32),
                    'role' => 'parent',
                    'status' => $number === 3 ? 'inactive' : 'active',
                ],
            );
        }

        $cognitive = LearningDomain::firstOrCreate(
            ['name' => 'Memory and Attention'],
            [
                'name_ar' => 'الذاكرة والانتباه',
                'skill_type' => 'cognitive',
            ],
        );

        $academic = LearningDomain::firstOrCreate(
            ['name' => 'Early Math'],
            [
                'name_ar' => 'الرياضيات المبكرة',
                'skill_type' => 'academic',
            ],
        );

        Activity::firstOrCreate(
            ['learning_domain_id' => $cognitive->id, 'title' => 'Memory Match'],
            [
                'title_ar' => 'مطابقة الصور',
                'type' => 'game',
                'difficulty' => 'easy',
                'is_active' => true,
            ],
        );

        Activity::firstOrCreate(
            ['learning_domain_id' => $academic->id, 'title' => 'Count the Stars'],
            [
                'title_ar' => 'عدّ النجوم',
                'type' => 'exercise',
                'difficulty' => 'medium',
                'is_active' => false,
            ],
        );
    }
    }


