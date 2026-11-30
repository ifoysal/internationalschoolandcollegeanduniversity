<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\MessageParticipant;
use App\Models\MessageThread;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessagingController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $threads = MessageThread::whereHas('participants', fn ($q) => $q->where('user_id', $user->id))
            ->with([
                'creator.profile',
                'participants' => fn ($q) => $q->with('user.profile'),
                'messages' => fn ($q) => $q->latest()->limit(1)->with('sender.profile'),
            ])
            ->latest('updated_at')
            ->paginate(20);

        $unread = [];
        foreach ($threads as $thread) {
            $me = $thread->participants->firstWhere('user_id', $user->id);
            $lastRead = $me?->last_read_at;
            $unread[$thread->id] = $thread->messages
                ->where('sender_id', '!=', $user->id)
                ->filter(fn ($m) => ! $lastRead || $m->created_at->gt($lastRead))
                ->count();
        }

        $users = User::where('institution_id', $user->institution_id)
            ->where('id', '!=', $user->id)
            ->where('status', 'active')
            ->with('profile')
            ->orderBy('email')
            ->get()
            ->map(fn ($u) => ['id' => $u->id, 'name' => $this->displayName($u)])
            ->values();

        return view('admin.inbox.index', compact('threads', 'unread', 'users'));
    }

    public function show(Request $request, MessageThread $thread)
    {
        $this->authorizeParticipant($request, $thread);

        $thread->load(['creator.profile', 'participants.user.profile', 'messages.sender.profile']);
        $thread->participants()->where('user_id', $request->user()->id)
            ->update(['last_read_at' => now()]);

        return view('admin.inbox.show', compact('thread'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:190'],
            'body' => ['required', 'string', 'max:10000'],
            'participant_ids' => ['required', 'array', 'min:1'],
            'participant_ids.*' => ['string', 'distinct'],
        ]);

        $user = $request->user();
        $participantIds = collect($data['participant_ids'])
            ->push($user->id)
            ->unique()
            ->values();

        $validIds = User::where('institution_id', $user->institution_id)
            ->whereIn('id', $participantIds)
            ->pluck('id');

        abort_unless($validIds->count() === $participantIds->count(), 422, 'Invalid participants.');

        $thread = DB::transaction(function () use ($data, $user, $validIds) {
            $thread = MessageThread::create([
                'institution_id' => $user->institution_id,
                'subject' => $data['subject'],
                'created_by' => $user->id,
            ]);

            foreach ($validIds as $uid) {
                MessageParticipant::create([
                    'message_thread_id' => $thread->id,
                    'user_id' => $uid,
                    'last_read_at' => $uid === $user->id ? now() : null,
                ]);
            }

            Message::create([
                'message_thread_id' => $thread->id,
                'sender_id' => $user->id,
                'body' => $data['body'],
            ]);

            return $thread;
        });

        return redirect()->route('admin.inbox.show', $thread)->with('success', __('portal.messaging.thread_created'));
    }

    public function reply(Request $request, MessageThread $thread)
    {
        $this->authorizeParticipant($request, $thread);

        $data = $request->validate(['body' => ['required', 'string', 'max:10000']]);

        Message::create([
            'message_thread_id' => $thread->id,
            'sender_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        $thread->participants()->where('user_id', $request->user()->id)
            ->update(['last_read_at' => now()]);

        return back()->with('success', __('portal.messaging.reply_sent'));
    }

    private function authorizeParticipant(Request $request, MessageThread $thread): void
    {
        abort_unless($thread->institution_id === $request->user()->institution_id, 404);
        abort_unless(
            $thread->participants()->where('user_id', $request->user()->id)->exists(),
            403
        );
    }

    private function displayName(User $user): string
    {
        return $user->profile?->full_name_en
            ?? $user->profile?->full_name_bn
            ?? $user->name_en
            ?? $user->email
            ?? (string) $user->phone;
    }
}
