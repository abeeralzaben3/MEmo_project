<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('plan_activities', function (Blueprint $table) {
            $table->foreignId('external_activity_id')->nullable()->constrained('external_activities')->nullOnDelete();
        });

        // Earlier assignments kept a snapshot only. Never guess between duplicate library entries.
        DB::table('plan_activities as t')->join('goals as g','g.id','=','t.goal_id')
            ->join('learning_plans as p','p.id','=','g.learning_plan_id')
            ->whereNull('t.activity_id')->whereNotNull('t.external_url')
            ->select('t.id','t.external_url','t.external_title','t.external_type','p.specialist_id')
            ->chunkById(200,function ($tasks) {
                $saved = DB::table('external_activities')->whereIn('specialist_id',$tasks->pluck('specialist_id'))
                    ->whereIn('url',$tasks->pluck('external_url'))->get()->groupBy('specialist_id');
                foreach ($tasks as $task) {
                    $matches = $saved->get($task->specialist_id,collect())->filter(fn ($row) =>
                        $row->url === $task->external_url && $row->title === $task->external_title && $row->type === $task->external_type);
                    if ($matches->count() === 1) {
                        DB::table('plan_activities')->where('id',$task->id)->whereNull('external_activity_id')
                            ->update(['external_activity_id'=>$matches->first()->id]);
                    }
                }
            },'t.id','id');
    }

    public function down(): void
    {
        Schema::table('plan_activities', fn (Blueprint $table) => $table->dropConstrainedForeignId('external_activity_id'));
    }
};
