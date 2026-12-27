<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\LearningDomain;
use App\Models\LearningObjective;
use App\Models\SkillCategory;
use App\Models\SubSkill;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DashboardDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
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

            $memory = LearningDomain::firstOrCreate(
                ['name' => 'Memory and Attention'],
                ['name_ar' => 'الذاكرة والانتباه', 'code' => 'demo-memory-attention'],
            );

            $math = LearningDomain::firstOrCreate(
                ['name' => 'Early Math'],
                ['name_ar' => 'الرياضيات المبكرة', 'code' => 'demo-early-math'],
            );

            $this->seedActivity(
                domain: $memory,
                category: ['memory', 'Memory', 'الذاكرة'],
                skill: ['visual-recall', 'Visual Recall', 'التذكّر البصري'],
                objective: ['recall-pictures', 'Recall picture locations.', 'يتذكّر أماكن الصور.'],
                activity: [
                    'title' => 'Memory Match',
                    'title_ar' => 'مطابقة الصور',
                    'code' => 'demo-memory-match',
                    'type' => 'game',
                    'difficulty' => 'easy',
                    'is_active' => true,
                ],
            );

            $this->seedActivity(
                domain: $math,
                category: ['numbers', 'Numbers', 'الأعداد'],
                skill: ['counting', 'Counting', 'العدّ'],
                objective: ['count-objects', 'Count a group of objects.', 'يعدّ مجموعة من العناصر.'],
                activity: [
                    'title' => 'Count the Stars',
                    'title_ar' => 'عدّ النجوم',
                    'code' => 'demo-count-the-stars',
                    'type' => 'exercise',
                    'difficulty' => 'medium',
                    'is_active' => false,
                ],
            );
        });
    }

    private function seedActivity(
        LearningDomain $domain,
        array $category,
        array $skill,
        array $objective,
        array $activity,
    ): void {
        if ($domain->code === null) {
            $domain->update(['code' => 'domain-' . $domain->id]);
        }

        $categoryRecord = SkillCategory::firstOrCreate(
            ['learning_domain_id' => $domain->id, 'code' => $category[0]],
            ['name' => $category[1], 'name_ar' => $category[2]],
        );

        $skillRecord = SubSkill::firstOrCreate(
            ['skill_category_id' => $categoryRecord->id, 'code' => $skill[0]],
            ['name' => $skill[1], 'name_ar' => $skill[2]],
        );

        $objectiveRecord = LearningObjective::firstOrCreate(
            ['sub_skill_id' => $skillRecord->id, 'code' => $objective[0]],
            ['description' => $objective[1], 'description_ar' => $objective[2]],
        );

        $record = Activity::firstOrCreate(
            ['learning_domain_id' => $domain->id, 'title' => $activity['title']],
            [
                ...$activity,
                'learning_objective_id' => $objectiveRecord->id,
                'template_key' => 'choice',
            ],
        );

        $record->forceFill([
            'code' => $record->code ?? $activity['code'],
            'learning_objective_id' => $record->learning_objective_id ?? $objectiveRecord->id,
            'template_key' => $record->template_key ?? 'choice',
        ]);

        if ($record->isDirty()) {
            $record->save();
        }

        $record->levels()->firstOrCreate([
            'difficulty' => $record->difficulty,
        ]);
    }
}