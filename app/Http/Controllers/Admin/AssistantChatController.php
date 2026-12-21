<?php

namespace App\Http\Controllers\Admin;

use App\Models\AssistantConversation;
use App\Models\AssistantMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssistantChatController
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $conversations = AssistantConversation::with(['user:id,name,email', 'latestMessage'])
            ->withCount('messages')
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function ($matches) use ($like): void {
                    $matches->where('title', 'like', $like)
                        ->orWhere('page', 'like', $like)
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $like)->orWhere('email', 'like', $like))
                        ->orWhereHas('messages', fn ($message) => $message->where('content', 'like', $like));
                });
            })
            ->orderByDesc('last_message_at')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('admin.chats.index', [
            'title' => 'Discussions IA',
            'conversations' => $conversations,
            'search' => $search,
        ]);
    }

    public function show(AssistantConversation $conversation): View
    {
        $conversation->load(['user:id,name,email', 'messages']);

        return view('admin.chats.show', [
            'title' => 'Discussion — '.$conversation->displayName(),
            'conversation' => $conversation,
        ]);
    }

    public function destroy(AssistantConversation $conversation): RedirectResponse
    {
        $conversation->delete();

        return redirect()->route('admin.chats.index')->with('status', 'Discussion supprimée.');
    }

    public function destroyMessage(AssistantConversation $conversation, AssistantMessage $message): RedirectResponse
    {
        abort_unless($message->assistant_conversation_id === $conversation->id, 404);
        $message->delete();

        $latest = $conversation->messages()->latest('created_at')->latest('id')->first();
        if ($latest === null) {
            $conversation->delete();

            return redirect()->route('admin.chats.index')->with('status', 'Discussion supprimée.');
        }
        $conversation->forceFill(['last_message_at' => $latest->created_at])->save();

        return redirect()->route('admin.chats.show', $conversation)->with('status', 'Message supprimé.');
    }
}
