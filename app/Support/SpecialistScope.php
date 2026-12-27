<?php

namespace App\Support;

use App\Models\Child;
use App\Models\ChildSpecialist;
use App\Models\ExternalActivity;
use App\Models\ProgressReport;
use App\Models\Goal;
use App\Models\PlanActivity;
use App\Models\Session;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class SpecialistScope
{
    public readonly int $id;

    public function __construct(User $user)
    {
        $this->id = $user->specialistProfile->id;
    }

    public function links(): Builder
    {
        return ChildSpecialist::query()
            ->where('specialist_id', $this->id)
            ->where('status', 'active')
            ->whereNull('ended_at');
    }

    public function children(): Builder
    {
        return Child::query()->whereIn('id', $this->links()->select('child_id'));
    }

    public function goals(): Builder
    {
        return Goal::query()->whereHas('learningPlan', fn (Builder $query) => $query
            ->where('specialist_id', $this->id)
            ->whereIn('child_id', $this->links()->select('child_id')));
    }

    public function externalActivities(): Builder
    {
        return ExternalActivity::query()->where('specialist_id', $this->id);
    }

    public function reports(): Builder
    {
        return ProgressReport::query()->whereHas('learningPlan', fn (Builder $plan) => $plan
            ->where('specialist_id', $this->id)->whereIn('child_id', $this->links()->select('child_id')));
    }

    public function assignments(): Builder
    {
        return PlanActivity::query()->whereIn('goal_id', $this->goals()->select('id'));
    }

    public function sessions(): Builder
    {
        return Session::query()->where('specialist_id', $this->id)
            ->whereIn('child_id', $this->links()->select('child_id'));
    }
}
