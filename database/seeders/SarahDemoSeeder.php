<?php

namespace Database\Seeders;

use App\Models\{Activity, ActivityResult, Child, ChildSpecialist, LearningPlan, Reward, Session, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SarahDemoSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('local'), 403);

        DB::transaction(function () {
            $user = User::where('role', 'child')->where('full_name', 'sarah')->where('status', 'active')->sole();
            $child = Child::whereUserId($user->id)->lockForUpdate()->sole();
            $parent = $child->activeParents()->firstOrFail();
            $specialist = ChildSpecialist::whereChildId($child->id)->whereStatus('active')
                ->whereNull('ended_at')->sole()->specialist_id;
            $pair = ['child_id' => $child->id, 'specialist_id' => $specialist];
            $plan = LearningPlan::where($pair)->whereStatus('active')->sole();
            $goal = $plan->goals()->firstOrCreate(['title' => 'Demo: remember pictures and patterns'],
                ['target_score' => 10, 'status' => 'in_progress']);
            $admin = User::whereRole('admin')->whereStatus('active')->whereEmail('walkthrough-admin@memo.test')->firstOrFail();
            $today = now(Session::DISPLAY_TIMEZONE)->startOfDay();
            $sessions = [];
            foreach ([-3, -1, 1, 3] as $offset) {
                $key = $pair + ['notes' => 'Sarah demo session '.$offset];
                $session = Session::where($key)->first();
                if (!$session) {
                    $start = $today->copy()->addDays($offset)->setTime(16, 0)->utc();
                    while (Session::hasConfirmedOverlap($child->id, $specialist, $start, 30)) {
                        $start->addMinutes(30);
                        if ($start->copy()->timezone(Session::DISPLAY_TIMEZONE)->hour >= 20) {
                            throw new \RuntimeException('No free demo slot.');
                        }
                    }
                    $session = new Session($key + [
                        'booked_by' => $parent->id, 'scheduled_at' => $start, 'duration_minutes' => 30,
                        'status' => $offset < 0 ? 'completed' : 'confirmed',
                    ]);
                    if ($offset < 0) {
                        $session->forceFill([
                            'attended_at' => $start, 'ended_at' => $start->copy()->addMinutes(30),
                            'evaluated_at' => $start->copy()->addMinutes(35),
                            'shared_feedback' => $offset === -3 ? 'Demo: Good work spotting patterns. Try a longer sequence next time.' : 'Demo: You remembered nine pairs. Try naming each picture as you play.',
                        ]);
                    }
                    $session->save();
                }
                $sessions[$offset] = $session;
            }

            foreach ([
                ['walkthrough-visual-patterns', -3, 7, 'Find the next shape in each pattern.'],
                ['walkthrough-color-recall', -2, 8, 'Remember the colors in order.'],
                ['demo-memory-match', -1, 9, 'Match each picture with its pair.'],
                ['walkthrough-shape-search', 0, 8, 'Find all the triangles.'],
                ['walkthrough-spot-difference', 0, null, 'Point to the item that is different.'],
                ['walkthrough-number-pairs', 0, null, 'Find pairs that add up to five.'],
                ['demo-memory-match', 1, null, 'Name each matching pair.'],
            ] as [$code, $offset, $score, $instructions]) {
                $activity = Activity::whereCode($code)->where('is_active', true)->firstOrFail();
                $day = $today->copy()->addDays($offset);
                $end = isset($sessions[$offset]) ? $sessions[$offset]->scheduled_at->copy()->addMinutes(20)
                    : ($offset === 0 ? now()->subMinutes(5) : $day->copy()->setTime(15, 0)->utc());
                $task = $goal->planActivities()->firstOrCreate(['instructions' => 'Demo: '.$instructions], [
                    'activity_id' => $activity->id, 'activity_level_id' => $activity->levels()->firstOrFail()->id,
                    'assigned_to' => 'child', 'status' => $score ? 'completed' : 'assigned',
                    'due_date' => $day->toDateString(), 'published_at' => $today->copy()->subDays(4)->utc(),
                    'published_by' => $admin->id,
                ]);
                if (!$score || !$task->wasRecentlyCreated) continue;
                $task->forceFill(['first_opened_at' => $end->copy()->subMinutes(2), 'completed_at' => $end])->save();
                $result = ActivityResult::create([
                    'child_id' => $child->id, 'activity_id' => $activity->id, 'plan_activity_id' => $task->id,
                    'session_id' => $sessions[$offset]->id ?? null, 'score' => $score, 'max_score' => 10,
                    'attempts' => 1, 'duration_seconds' => 120, 'completed_at' => $end,
                ]);
                Reward::create(['child_id' => $child->id, 'activity_result_id' => $result->id,
                    'type' => 'star', 'title_ar' => 'نجمة تدريبية', 'title' => 'Demo: '.$activity->title.' Star', 'points' => 1, 'awarded_at' => $end]);
            }
        });
    }
}

