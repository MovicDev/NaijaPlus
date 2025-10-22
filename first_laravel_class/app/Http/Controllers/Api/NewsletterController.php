<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Mail;
use App\Mail\NewSubscriptionNotification;

class NewsletterController extends Controller
{
    public function subscribe(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|unique:newsletter_subscriptions,email',
            'name' => 'nullable|string|max:255',
            'preferences' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $subscription = NewsletterSubscription::create([
            'email' => $request->email,
            'name' => $request->name,
            'preferences' => $request->preferences,
            'is_active' => true
        ]);

        // Notify admin about new subscription
        try {
            $admin = env('ADMIN_EMAIL');
            if ($admin) {
                Mail::to($admin)->send(new NewSubscriptionNotification($subscription));
            }
        } catch (\Exception $e) {
            logger()->error('Failed to send subscription notification: ' . $e->getMessage());
        }

        return response()->json([
            'message' => 'Successfully subscribed to newsletter!',
            'subscription' => $subscription
        ], 201);
    }

    public function unsubscribe(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:newsletter_subscriptions,email'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $subscription = NewsletterSubscription::where('email', $request->email)->first();
        $subscription->update(['is_active' => false]);

        return response()->json([
            'message' => 'Successfully unsubscribed from newsletter.'
        ]);
    }
}