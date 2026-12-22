<?php

namespace App\Http\Controllers\Admin;

use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactMessageController
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->limit(100, '')->toString();

        $messages = ContactMessage::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($matches) => $matches
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')
                ->orWhere('subject', 'like', '%'.$search.'%')
                ->orWhere('message', 'like', '%'.$search.'%')))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.messages', [
            'title' => 'Messages',
            'messages' => $messages,
            'search' => $search,
        ]);
    }
}
