<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\ActivityResult;
use App\Models\Assessment;
use App\Models\Child;
use App\Models\ChildSpecialist;
use App\Models\LearningPlan;
use App\Models\Message;
use App\Models\ProgressReport;
use App\Models\Reward;
use App\Models\Session;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MemoWalkthroughSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local')) {
            throw new \RuntimeException('Run the Memo walkthrough seeder only in a local environment.');
        }

        $password = Str::random(20);
        $today = CarbonImmutable::today(Session::DISPLAY_TIMEZONE);
        $targetId = getenv('MEMO_DEMO_CHILD_ID');
        $target = $targetId === false ? null : Child::findOrFail((int) $targetId);

        DB::transaction(function () use ($password, $today, $target): void {
            $activity = Activity::whereCode('demo-memory-match')->where('is_active', true)->first();
            if (!$activity) {
                $this->call(DashboardDemoSeeder::class);
                $activity = Activity::whereCode('demo-memory-match')->where('is_active', true)->firstOrFail();
            }
            $level = $activity->levels()->firstOrCreate(['difficulty' => $activity->difficulty]);

            $admin = $this->account('admin', 'Memo Demo Admin', $password);
            $parent = $target ? $target->activeParents()->firstOrFail()
                : $this->account('parent', 'Al-Faris Demo Family', $password);
            $specialist = $this->account('specialist', 'Dr. Sarah Demo', $password)
                ->specialistProfile()->firstOrCreate([], [
                    'specialization' => 'Learning Support',
                    'qualification' => 'Special Education',
                    'experience_years' => 8,
                    'verification_status' => 'approved',
                    'bio' => 'Demo specialist focused on memory and attention.',
                ]);
            $child = $target ?? $this->account('child', 'Adam Demo', $password)->childProfile()
                ->firstOrCreate([], ['date_of_birth' => '2018-06-20', 'gender' => 'male']);
            if (!$target) {
                $child->parents()->syncWithoutDetaching([$parent->id]);
            }
            $link = ['child_id' => $child->id, 'specialist_id' => $specialist->id];
            ChildSpecialist::firstOrCreate($link, ['status' => 'active', 'assigned_at' => now()]);
            $assessment = Assessment::firstOrCreate($link + [
                'learning_domain_id' => $activity->learning_domain_id,
                'assessment_type' => 'Demo memory baseline',
            ], ['assessment_date' => now()->subDays(5), 'status' => 'completed', 'total_score' => 6, 'max_score' => 10]);
            $plan = LearningPlan::firstOrCreate($link + ['title' => 'Demo Memory Adventures'], [
                'assessment_id' => $assessment->id,
                'learning_domain_id' => $activity->learning_domain_id,
                'status' => 'active',
                'start_date' => $today->toDateString(),
            ]);
            $goal = $plan->goals()->firstOrCreate(['title' => 'Recall matching pictures'], [
                'target_score' => 10, 'current_score' => 8, 'status' => 'in_progress',
            ]);
            $assignment = ['activity_id' => $activity->id, 'activity_level_id' => $level->id, 'assigned_to' => 'child'];
            $goal->planActivities()->firstOrCreate(['instructions' => 'Demo request: match the picture pairs, then describe two images.'], $assignment + [
                'status' => 'pending_review', 'due_date' => now(Session::DISPLAY_TIMEZONE)->addDays(3)->toDateString(),
            ]);
            $completed = $goal->planActivities()->firstOrCreate(['instructions' => 'Demo practice: remember the locations of the matching cards.'], $assignment + [
                'status' => 'completed', 'due_date' => $today->toDateString(), 'published_by' => $admin->id, 'published_at' => now()->subDay(),
            ]);
            $completed->update(['due_date' => $today->toDateString()]);

            $examples = [
                ['visual-patterns', 'Picture Patterns', 'أنماط الصور', 'What comes next: circle, square, circle?', ['Square', 'Triangle', 'Star']],
                ['shape-search', 'Shape Search', 'البحث عن الأشكال', 'Which shape has three sides?', ['Triangle', 'Circle', 'Square']],
                ['color-recall', 'Color Recall', 'تذكّر الألوان', 'Which color did we see first: blue, green, yellow?', ['Blue', 'Green', 'Yellow']],
                ['spot-difference', 'Spot the Difference', 'اكتشف الفرق', 'Which item is different?', ['Leaf', 'Circle', 'Circle']],
                ['number-pairs', 'Number Pairs', 'أزواج الأرقام', 'What number pairs with 3 to make 5?', ['2', '1', '4']],
            ];
            foreach ($examples as $index => [$code, $title, $titleAr, $question, $options]) {
                $practice = Activity::firstOrCreate(['code' => 'walkthrough-'.$code], [
                    'title' => $title, 'title_ar' => $titleAr, 'learning_domain_id' => $activity->learning_domain_id,
                    'learning_objective_id' => $activity->learning_objective_id, 'type' => 'exercise',
                    'difficulty' => 'easy', 'template_key' => 'choice', 'is_active' => true,
                    'content_json' => ['question' => $question, 'options' => $options],
                ]);
                $practiceLevel = $practice->levels()->firstOrCreate(['difficulty' => 'easy']);
                $dueDate = $today->addDays($index === 4 ? 1 : 0)->toDateString();
                $task = $goal->planActivities()->firstOrCreate([
                    'activity_id' => $practice->id, 'instructions' => 'Demo dashboard: '.$question,
                ], [
                    'activity_level_id' => $practiceLevel->id, 'assigned_to' => 'child', 'status' => 'assigned',
                    'due_date' => $dueDate, 'published_by' => $admin->id, 'published_at' => now()->subDay(),
                ]);
                $task->update(['due_date' => $dueDate]);
            }
            $child->user->memoNotifications()->firstOrCreate(['type' => 'walkthrough.dashboard'], [
                'title' => 'Your tasks are ready', 'message' => 'Open your weekly planner to see today’s activities.',
            ]);
            $result = ActivityResult::firstOrCreate(['plan_activity_id' => $completed->id], [
                'child_id' => $child->id, 'activity_id' => $activity->id, 'score' => 8, 'max_score' => 10,
                'duration_seconds' => 90, 'completed_at' => now(),
            ]);
            Reward::firstOrCreate(['child_id' => $child->id, 'title' => 'Demo Memory Star'], [
                'activity_result_id' => $result->id, 'type' => 'star', 'title_ar' => 'نجمة الذاكرة',
                'points' => 1, 'awarded_at' => now(),
            ]);
            if (!$target) {
                ProgressReport::firstOrCreate(['learning_plan_id' => $plan->id, 'source' => 'manual'], [
                'period_start' => now()->subDays(5)->toDateString(), 'period_end' => $today->toDateString(),
                'status' => 'published', 'published_at' => now(),
                'content' => ['title' => 'Demo Weekly Progress', 'summary' => 'Adam matched 8 of 10 pictures and is ready to practice a new set.'],
                ]);
                Message::firstOrCreate([
                'child_id' => $child->id, 'sender_id' => $specialist->user_id, 'receiver_id' => $parent->id,
                'message_content' => 'Demo message: Adam did well on Memory Match today. His progress report is ready.',
                ], ['sent_at' => now()]);
            }
            $session = Session::firstOrCreate($link + ['booked_by' => $parent->id, 'notes' => 'Demo session: Memory Match practice', 'status' => 'confirmed'], [
                'scheduled_at' => now()->addDay(), 'duration_minutes' => 30, 'status' => 'confirmed',
            ]);
            if ($session->scheduled_at->isPast()) {
                $session->update(['scheduled_at' => now()->addDay()]);
            }
        });
    }

    private function account(string $role, string $name, string $password): User
    {
        $account = User::firstOrCreate(['email' => "walkthrough-{$role}@memo.test"], [
            'full_name' => $name, 'username' => "walkthrough_{$role}", 'role' => $role,
            'status' => 'active', 'password' => $password,
        ]);
        if ($account->wasRecentlyCreated && $role !== 'child') {
            $this->command?->info($account->email.' / '.$password);
        }

        return $account;
    }
}
