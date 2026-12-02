<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PushBroadcast;
use App\Services\Push\PushSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/**
 * Admin > Push Notifications: send a push by hand to app users who have
 * alerts on (promotion, awareness, new feature, or by gender).
 */
class PushBroadcastController extends Controller
{
    public function index()
    {
        abort_if(! userCan('setting.update'), 403);

        return view('backend.push.index', [
            'broadcasts' => PushBroadcast::with('admin:id,name')->latest()->paginate(20),
            'types' => PushBroadcast::TYPES,
            'credentialsOk' => PushSender::credentialsAvailable(),
            'enabled' => PushSender::enabled(),
            'validateOnly' => PushSender::validateOnly(),
        ]);
    }

    public function store(Request $request, PushSender $sender)
    {
        abort_if(! userCan('setting.update'), 403);

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(PushBroadcast::TYPES))],
            'title' => 'required|string|max:65',
            'body' => 'required|string|max:240',
        ]);

        if (! PushSender::enabled()) {
            flashError(__('Push notifications are switched off (JOB_PUSH_ENABLED).'));

            return back()->withInput();
        }

        if (! PushSender::credentialsAvailable()) {
            flashError(__('Firebase key file is missing on the server, so nothing was sent.'));

            return back()->withInput();
        }

        // A double click or a resubmitted form must not reach every phone twice.
        $repeat = PushBroadcast::where('type', $data['type'])
            ->where('title', $data['title'])
            ->where('body', $data['body'])
            ->whereIn('status', ['sending', 'sent'])
            ->where('created_at', '>=', now()->subMinutes(10))
            ->exists();

        if ($repeat) {
            flashError(__('This notification was already sent a few minutes ago.'));

            return back();
        }

        $broadcast = PushBroadcast::create([
            'type' => $data['type'],
            'topic' => PushBroadcast::TYPES[$data['type']]['topic'],
            'title' => trim($data['title']),
            'body' => trim($data['body']),
            'status' => 'sending',
            'admin_id' => auth('admin')->id(),
        ]);

        try {
            $sender->send(PushSender::message(
                ['topic' => $broadcast->topic],
                $broadcast->title,
                $broadcast->body,
                ['type' => $broadcast->type]
            ));

            $broadcast->update(['status' => PushSender::validateOnly() ? 'validated' : 'sent']);

            PushSender::validateOnly()
                ? flashSuccess(__('Checked by Firebase but not delivered (validate-only mode is on).'))
                : flashSuccess(__('Notification sent.'));
        } catch (\Throwable $e) {
            $broadcast->update(['status' => 'failed', 'error' => $e->getMessage()]);
            Log::error("Push broadcast {$broadcast->id} failed: ".$e->getMessage());

            flashError(__('Sending failed').': '.$e->getMessage());
        }

        return back();
    }
}
