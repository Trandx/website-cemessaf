<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MessageController extends Controller
{
    use HandlesContent;

    public function index(Request $request): View
    {
        $this->authorize('manage-messages');

        return view('admin.messages.index', [
            'messages' => ContactMessage::query()->with('site')
                ->when($request->integer('centre'), fn ($q, $id) => $q->where('site_id', $id))
                ->when($request->query('filtre') === 'non-lus', fn ($q) => $q->unread())
                ->latest()->paginate(\App\Support\Settings::perPage())->withQueryString(),
            'sites' => Site::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function show(ContactMessage $message): View
    {
        $this->authorize('manage-messages');
        if (! $message->read_at) {
            $message->update(['read_at' => now()]);
        }

        return view('admin.messages.show', ['message' => $message->load('site')]);
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $this->authorize('manage-messages');
        $message->delete();
        $this->audit('message.deleted', 'Suppression du message de '.$message->name, $message);

        return redirect()->route('admin.messages.index')->with('success', 'Message supprimé.');
    }
}
