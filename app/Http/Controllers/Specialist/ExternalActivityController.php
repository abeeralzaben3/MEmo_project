<?php

namespace App\Http\Controllers\Specialist;

use App\Support\SpecialistScope;
use App\Support\ActivityDestination;
use App\Services\ActivityDraft;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExternalActivityController
{
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validateWithBag('externalActivity', $this->rules() + [
            'description' => ['nullable', 'string', 'max:600'],
            'learning_goal' => ['nullable', 'string', 'max:400'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'difficulty' => ['nullable', 'in:easy,medium,hard'],
            'cover_token' => ['nullable', 'uuid'],
        ]);
        $details = array_filter(array_diff_key($data, $this->rules(), ['cover_token' => true]), 'filled');
        if ($token = $data['cover_token'] ?? null) {
            $preview = Cache::get('activity-cover:'.$request->user()->id.':'.$token);
            if (!$preview || $preview['input'] !== $request->only(['title', 'type', 'url', 'difficulty'])) {
                throw ValidationException::withMessages(['cover_token' => 'Preview expired or changed. Generate again or save without the cover.'])->errorBag('externalActivity');
            }
            File::ensureDirectoryExists(public_path('images/activities'));
            $details['cover'] = 'images/activities/'.$token.'.svg';
            abort_unless(File::put(public_path($details['cover']), $preview['bytes']), 500);
        }
        $data = array_intersect_key($data, $this->rules());
        if ($details) {
            $data['details'] = $details;
        }

        $scope = new SpecialistScope($request->user());
        $activity = $scope->externalActivities()->create($data + ['specialist_id' => $scope->id]);

        if ($request->expectsJson()) {
            return response()->json($activity->only('id', 'title', 'type', 'details'), 201);
        }

        if (in_array($request->input('next'), ['library_assign', 'assign'], true)) {
            return redirect()->route('specialist.dashboard', ['screen'=>'library'])->with('assignSavedId', $activity->id);
        }


        return redirect()->route('specialist.dashboard', ['screen' => 'library'])
            ->with('externalActivitySaved', 'Activity saved to your Memo Library.');
    }

    public function preview(Request $request, ActivityDraft $draft): JsonResponse
    {
        $data = $request->validate($this->rules() + ['difficulty' => ['required', 'in:easy,medium,hard']]);
        $data['url'] = parse_url($data['url'], PHP_URL_HOST);

        $result = $draft->generate($data);
        if ($result['cover']) {
            $token = (string) Str::uuid();
            Cache::put('activity-cover:'.$request->user()->id.':'.$token, [
                'input' => $request->only(['title', 'type', 'url', 'difficulty']),
                'bytes' => base64_decode(explode(',', $result['cover'], 2)[1]),
            ], now()->addHour());
            $result['cover_token'] = $token;
        }

        return response()->json($result)->header('Cache-Control', 'no-store');
    }

    private function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:game,video,worksheet'],
            'url' => ['bail', 'required', 'url:https', 'max:2048', function ($attribute, $value, $fail) {
                if (!ActivityDestination::isAllowed($value)) {
                    $fail('Enter a public HTTPS activity link.');
                }
            }],
        ];
    }
}
