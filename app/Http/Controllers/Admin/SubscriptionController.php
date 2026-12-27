<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class SubscriptionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'subscriber_type' => ['nullable', Rule::in(['child', 'specialist'])],
            'subscription_status' => [
                'nullable', Rule::in(['pending', 'active', 'expired', 'cancelled']),
            ],
        ]);

        $query = Subscription::query()
            ->with('user:id,full_name,email,role')
            ->latest('id');

        foreach ($filters as $field => $value) {
            if ($value !== null) {
                $query->where($field, $value);
            }
        }

        return response()->json($query->paginate(25, [
            'id', 'user_id', 'child_id', 'subscriber_type', 'plan_type',
            'amount', 'currency', 'start_date', 'end_date',
            'subscription_status', 'payment_status',
        ])->withQueryString());
    }
}
