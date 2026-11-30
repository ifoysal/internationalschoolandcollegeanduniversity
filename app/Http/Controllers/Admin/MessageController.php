<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(): View
    {
        $messages = ContactMessage::with('institution')
            ->latest()
            ->paginate(25);

        return view('admin.messages.index', compact('messages'));
    }

    public function update(Request $request, ContactMessage $message): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['new', 'read', 'replied', 'closed'])],
        ]);

        $message->update($data);

        Audit::record('message.update', $message, null, $data, null);

        return redirect()->route('admin.messages.index')->with('status', 'Message status updated.');
    }
}
