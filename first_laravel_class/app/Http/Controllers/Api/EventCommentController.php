<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EventComment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Mail;
use App\Mail\NewCommentNotification;

class EventCommentController extends Controller
{
    public function index($eventId)
    {
        $comments = EventComment::where('event_id', $eventId)
            ->where('is_approved', true)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($comments);
    }

    // Admin: list all comments (includes unapproved)
    public function listAll(Request $request)
    {
        $apiKey = $request->header('X-ADMIN-KEY') ?? $request->query('admin_key');
        if ($apiKey !== env('ADMIN_API_KEY')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $comments = EventComment::orderBy('created_at', 'desc')->get();
        return response()->json($comments);
    }

    // Admin: approve a comment
    public function approve(Request $request, $id)
    {
        $apiKey = $request->header('X-ADMIN-KEY') ?? $request->query('admin_key');
        if ($apiKey !== env('ADMIN_API_KEY')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $comment = EventComment::findOrFail($id);
        $comment->is_approved = true;
        $comment->save();

        return response()->json(['message' => 'Comment approved', 'comment' => $comment]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'event_id' => 'required|string',
            'user_name' => 'required|string|max:255',
            'email' => 'required|email',
            'comment' => 'required|string',
            'rating' => 'nullable|integer|min:1|max:5'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $comment = EventComment::create([
            'event_id' => $request->event_id,
            'user_name' => $request->user_name,
            'email' => $request->email,
            'comment' => $request->comment,
            'rating' => $request->rating,
            'is_approved' => false // Requires moderation
        ]);

        // Notify admin about new comment (if configured)
        try {
            $admin = env('ADMIN_EMAIL');
            if ($admin) {
                Mail::to($admin)->send(new NewCommentNotification($comment));
            }
        } catch (\Exception $e) {
            // Log and continue without failing the request
            logger()->error('Failed to send new comment notification: ' . $e->getMessage());
        }

        return response()->json($comment, 201);
    }
}