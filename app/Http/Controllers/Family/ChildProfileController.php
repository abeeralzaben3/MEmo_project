<?php

namespace App\Http\Controllers\Family;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ChildProfileController
{
    public function store(Request $request): RedirectResponse
    {
        $parent = $request->user();
        abort_unless($parent?->role === 'parent' && $parent->status === 'active', 403);
        $data = $request->validateWithBag('childProfile', [
            'full_name' => ['required', 'string', 'max:150'],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'gender' => ['required', Rule::in(['female', 'male'])],
        ]);

        $child = DB::transaction(function () use ($parent, $data) {
            // A child profile uses the existing users table, which requires unique sign-in fields.
            $username = 'child-'.Str::uuid();
            $account = User::forceCreate([
                'full_name' => $data['full_name'],
                'username' => $username,
                'email' => $username.'@memo.invalid',
                'password' => Str::random(64),
                'role' => 'child',
                'status' => 'active',
            ]);

            $profile = $account->childProfile()->create([
                'date_of_birth' => $data['date_of_birth'],
                'gender' => $data['gender'],
            ]);
            $parent->children()->attach($profile->id);

            return $profile;
        }, 3);

        return redirect()->route('family.conversations', ['view' => 'tasks', 'child' => $child->id])
            ->with('familyStatus', 'Child profile added.');
    }
}
