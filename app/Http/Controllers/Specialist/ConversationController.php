<?php

namespace App\Http\Controllers\Specialist;

use App\Models\Message;
use App\Events\MemoMessageSaved;
use App\Support\ConversationAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;
use App\Support\SpecialistScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConversationController
{
    public static function workspace(Request $request, SpecialistScope $scope): array
    {
        $children = $scope->children()->with([
            'user:id,full_name',
            'parents' => fn ($query) => $query->where('role', 'parent')->where('status', 'active')->select('users.id', 'full_name')->orderBy('users.id'),
        ])->orderBy('id')->get();

        $conversations = $children->flatMap(fn ($child) => $child->parents->map(fn ($parent) => [
            'child_id' => $child->id, 'child' => $child->user->full_name, 'parent_id' => $parent->id, 'parent' => $parent->full_name,
        ]));
        $actor = $request->user()->id;
        $activity = self::conversationActivity($actor, $children->modelKeys());
        $conversations = $conversations->map(function ($item) use ($activity) {
            $summary = $activity->get($item['child_id'].':'.$item['parent_id']);

            return $item + ['last_message' => $summary?->lastMessage, 'unread' => (int) ($summary?->unread ?? 0)];
        })->sortBy('parent', SORT_NATURAL | SORT_FLAG_CASE);
        $recent = $conversations->filter(fn ($item) => $item['last_message'])
            ->sortByDesc(fn ($item) => $item['last_message']->id);
        $linked = $conversations->reject(fn ($item) => $item['last_message']);

        $explicit = $request->filled('child') || $request->filled('parent');
        $selected = $explicit ? $recent->concat($linked)->first(fn ($item) =>
            $item['child_id'] === $request->integer('child', $item['child_id'])
            && $item['parent_id'] === $request->integer('parent', $item['parent_id'])) : $recent->first();
        abort_if($explicit && !$selected, 404);

        return [
            'recentConversations' => $recent,
            'linkedParents' => $linked,
            'conversation' => $selected,
            'messages' => $selected ? self::thread($actor, $selected['parent_id'], $selected['child_id'])
                ->paginate(30)->withQueryString() : null,
        ];
    }

    private static function conversationActivity(int $actor, array $children): \Illuminate\Support\Collection
    {
        $messages = Message::query()->whereIn('child_id', $children)
            ->where(fn (Builder $query) => $query->where('sender_id', $actor)->orWhere('receiver_id', $actor))
            ->select('id', 'child_id')
            ->selectRaw('CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END AS parent_id', [$actor])
            ->selectRaw('CASE WHEN receiver_id = ? AND is_read = ? THEN 1 ELSE 0 END AS unread', [$actor, false]);
        $summaries = DB::query()->fromSub($messages, 'conversation_messages')
            ->select('child_id', 'parent_id')->selectRaw('MAX(id) AS last_id, SUM(unread) AS unread')
            ->groupBy('child_id', 'parent_id')->get();
        $lastMessages = Message::whereKey($summaries->pluck('last_id'))->get()->keyBy('id');

        return $summaries->keyBy(function ($summary) use ($lastMessages) {
            $summary->lastMessage = $lastMessages->get($summary->last_id);

            return $summary->child_id.':'.$summary->parent_id;
        });
    }

    public function read(Request $request, int $child, int $recipient): JsonResponse
    {
        $this->authorizeConversation($request, $child, $recipient);
        $data = $request->validate(['through' => ['required', 'integer', 'min:1']]);

        $unread = Message::query()->where('child_id', $child)->where('sender_id', $recipient)
            ->where('receiver_id', $request->user()->id)->where('is_read', false);
        (clone $unread)->where('id', '<=', $data['through'])->update(['is_read' => true]);

        return response()->json(['unread' => $unread->count()]);
    }

    public function index(Request $request, int $child, int $recipient): JsonResponse
    {
        $this->authorizeConversation($request, $child, $recipient);

        $thread = self::thread($request->user()->id, $recipient, $child);
        if ($request->has('after')) {
            $data = $request->validate(['after' => ['required', 'integer', 'min:0']]);
            $messages = $thread->reorder('id')->where('id', '>', $data['after'])->limit(101)->get();

            return response()->json(['data' => $messages->take(100)->values(), 'has_more' => $messages->count() > 100]);
        }

        return response()->json($thread->paginate(30));
    }

    public function store(Request $request, int $child, int $recipient): JsonResponse
    {
        $this->authorizeConversation($request, $child, $recipient);
        $data = $request->validate(['message' => ['required', 'string', 'max:2000']]);

        $message = $request->user()->sentMessages()->create([
            'receiver_id' => $recipient,
            'child_id' => $child,
            'message_content' => $data['message'],
            'sent_at' => now(),
        ]);

        $actor = $request->user();
        $channel = $actor->role === 'parent'
            ? ConversationAccess::name($child, $actor->id, $recipient)
            : ConversationAccess::name($child, $recipient, $actor->id);
        DB::afterCommit(static function () use ($channel, $message): void {
            try {
                event(new MemoMessageSaved($channel, $message->id));
            } catch (Throwable) {
                Log::warning('Message saved but broadcasting failed.', ['message_id' => $message->id]);
            }
        });

        return response()->json($message->only('id', 'sender_id', 'message_content', 'sent_at'), 201);
    }

    public function parentPage(Request $request, int $child, int $recipient): View
    {
        $this->authorizeConversation($request, $child, $recipient);

        return view('family.messages', [
            'childId' => $child,
            'recipient' => $recipient,
            'account' => $request->user(),
            'messages' => self::thread($request->user()->id, $recipient, $child)->paginate(30)->withQueryString(),
        ]);
    }

    private function authorizeConversation(Request $request, int $child, int $recipient): void
    {
        $user = $request->user();
        if ($request->routeIs('api.specialist.messages.*')) {
            abort_unless(ConversationAccess::channel($user, $child, $recipient, $user->id), 404);

            return;
        }

        abort_unless($user?->role === 'parent' && $user->status === 'active', 403);
        abort_unless(ConversationAccess::channel($user, $child, $user->id, $recipient), 404);
    }
    private static function thread(int $actor, int $recipient, int $child): Builder
    {
        return Message::query()->select('id', 'sender_id', 'receiver_id', 'message_content', 'sent_at')
            ->where('child_id', $child)
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $pair) => $pair->where('sender_id', $actor)->where('receiver_id', $recipient))
                ->orWhere(fn (Builder $pair) => $pair->where('sender_id', $recipient)->where('receiver_id', $actor)))
            ->latest('sent_at')->latest('id');
    }
}
