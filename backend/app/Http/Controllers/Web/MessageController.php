<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index()
    {
        // Get conversations (unique users the current user has messaged with)
        $conversations = Message::where(function ($query) {
                $query->where('sender_id', auth()->id())
                      ->orWhere('receiver_id', auth()->id());
            })
            ->with(['sender', 'receiver'])
            ->get()
            ->groupBy(function ($message) {
                return $message->sender_id === auth()->id() 
                    ? $message->receiver_id 
                    : $message->sender_id;
            })
            ->map(function ($messages) {
                $latestMessage = $messages->sortByDesc('created_at')->first();
                $otherUserId = $latestMessage->sender_id === auth()->id() 
                    ? $latestMessage->receiver_id 
                    : $latestMessage->sender_id;
                
                return [
                    'user' => User::find($otherUserId),
                    'latest_message' => $latestMessage,
                    'unread_count' => $messages->where('receiver_id', auth()->id())
                                              ->where('is_read', false)
                                              ->count()
                ];
            })
            ->sortByDesc('latest_message.created_at');

        return view('web.messages.index', compact('conversations'));
    }

    public function show(User $user)
    {
        // Get messages between current user and selected user
        $messages = Message::where(function ($query) use ($user) {
                $query->where('sender_id', auth()->id())
                      ->where('receiver_id', $user->id);
            })
            ->orWhere(function ($query) use ($user) {
                $query->where('sender_id', $user->id)
                      ->where('receiver_id', auth()->id());
            })
            ->with(['sender', 'receiver'])
            ->orderBy('created_at')
            ->get();

        // Mark messages as read
        Message::where('sender_id', $user->id)
            ->where('receiver_id', auth()->id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return view('web.messages.show', compact('user', 'messages'));
    }

    public function store(Request $request, User $user)
    {
        $request->validate([
            'message' => 'required|string|max:1000',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        $attachment = null;
        if ($request->hasFile('attachment')) {
            $attachment = $request->file('attachment')->store('message-attachments', 'private');
        }

        Message::create([
            'sender_id' => auth()->id(),
            'receiver_id' => $user->id,
            'message' => $request->message,
            'attachment' => $attachment,
            'is_read' => false,
        ]);

        return back()->with('success', 'Message sent successfully.');
    }
}
