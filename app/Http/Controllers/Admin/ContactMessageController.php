<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminCounts;
use Illuminate\Http\Request;
use Modules\Contact\Entities\Contact;

/** Messages sent with the "Contact us" form of the website and the app. */
class ContactMessageController extends Controller
{
    public function index(Request $request)
    {
        abort_if(! userCan('contact.view'), 403);

        $query = Contact::query()->latest('id');
        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->where(fn ($q) => $q->where('name', 'like', "%$keyword%")
                ->orWhere('email', 'like', "%$keyword%")
                ->orWhere('subject', 'like', "%$keyword%")
                ->orWhere('message', 'like', "%$keyword%"));
        }
        if ($request->status === 'unread') {
            $query->whereNull('read_at');
        } elseif ($request->status === 'read') {
            $query->whereNotNull('read_at');
        }

        return view('backend.contact-messages.index', [
            'messages' => $query->paginate(20)->withQueryString(),
            'unread' => Contact::whereNull('read_at')->count(),
        ]);
    }

    /** Opening a message marks it as read. */
    public function show(Contact $message)
    {
        abort_if(! userCan('contact.view'), 403);

        if (! $message->read_at) {
            $message->forceFill(['read_at' => now()])->save();
            AdminCounts::forget();
        }

        return view('backend.contact-messages.show', compact('message'));
    }

    public function unread(Contact $message)
    {
        abort_if(! userCan('contact.view'), 403);

        $message->forceFill(['read_at' => null])->save();
        AdminCounts::forget();
        flashSuccess(__('The message is marked as not read.'));

        return redirect()->route('admin.contact-messages.index');
    }

    public function destroy(Contact $message)
    {
        abort_if(! userCan('contact.delete'), 403);

        $message->delete();
        AdminCounts::forget();
        flashSuccess(__('The message was deleted.'));

        return redirect()->route('admin.contact-messages.index');
    }
}
