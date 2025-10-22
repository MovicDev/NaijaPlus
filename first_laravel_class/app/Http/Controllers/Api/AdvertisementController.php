<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Advertisement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class AdvertisementController extends Controller
{
    public function index()
    {
        $ads = Advertisement::active()
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($ads);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'image_url' => 'required|url',
            'link_url' => 'required|url',
            'position' => 'required|in:top,sidebar,inline,bottom',
            'size' => 'required|array',
            'theme' => 'required|in:light,dark',
            'sponsor' => 'required|array',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after:start_date'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $ad = Advertisement::create($request->all());
        return response()->json($ad, 201);
    }

    public function trackClick($id)
    {
        $ad = Advertisement::findOrFail($id);
        $ad->incrementClicks();
        
        return response()->json([
            'message' => 'Click tracked successfully',
            'redirect_url' => $ad->link_url
        ]);
    }

    public function trackView($id)
    {
        $ad = Advertisement::findOrFail($id);
        $ad->incrementViews();
        
        return response()->json([
            'message' => 'View tracked successfully'
        ]);
    }

    // Admin: toggle ad active state (simple API key protection)
    public function toggleActive(Request $request, $id)
    {
        $apiKey = $request->header('X-ADMIN-KEY') ?? $request->query('admin_key');
        if ($apiKey !== env('ADMIN_API_KEY')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $ad = Advertisement::findOrFail($id);
        $ad->is_active = !$ad->is_active;
        $ad->save();

        return response()->json(['message' => 'Ad active state toggled', 'is_active' => $ad->is_active]);
    }

    // Admin: update ad
    public function update(Request $request, $id)
    {
        $apiKey = $request->header('X-ADMIN-KEY') ?? $request->query('admin_key');
        if ($apiKey !== env('ADMIN_API_KEY')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $ad = Advertisement::findOrFail($id);
        $ad->update($request->only(['title','description','image_url','link_url','position','size','theme','sponsor','start_date','end_date','is_active']));

        return response()->json($ad);
    }
}