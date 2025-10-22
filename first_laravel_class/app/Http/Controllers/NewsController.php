<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class NewsController extends Controller
{
    public function index()
    {
        $mediastackKey = env('MEDIASTACK_KEY');
        $gnewsKey = env('GNEWS_KEY');
        $eventbriteKey = env('EVENTBRITE_KEY'); 

        try {
            // 1️⃣ Fetch news from Mediastack (Nigeria)
            $mediastack = Http::get("http://api.mediastack.com/v1/news", [
                'access_key' => $mediastackKey,
                'countries' => 'ng',
                'limit' => 10,
                'sort' => 'published_desc',
            ])->json();

            // 2️⃣ Fetch top news from GNews (Backup)
            $gnews = Http::get("https://gnews.io/api/v4/top-headlines", [
                'token' => $gnewsKey,
                'lang' => 'en',
                'country' => 'ng',
                'max' => 10,
            ])->json();

            // 3️⃣ (Optional) Fetch upcoming events in Nigeria
            $events = Http::withToken($eventbriteKey)->get("https://www.eventbriteapi.com/v3/events/search/", [
                'location.address' => 'Nigeria',
                'sort_by' => 'date',
                'page' => 1,
            ])->json();

            // 🧠 Merge and normalize data
            $mergedNews = collect($mediastack['data'] ?? [])
                ->merge($gnews['articles'] ?? [])
                ->take(20)
                ->map(function ($item) {
                    return [
                        'title' => $item['title'] ?? 'Untitled',
                        'description' => $item['description'] ?? '',
                        'url' => $item['url'] ?? '#',
                        'image' => $item['image'] ?? ($item['image'] ?? null),
                        'source' => $item['source'] ?? ($item['source']['name'] ?? 'Unknown'),
                        'published_at' => $item['published_at'] ?? ($item['publishedAt'] ?? null),
                    ];
                })
                ->values();

            // ✅ Return everything together
            return response()->json([
                'news' => $mergedNews,
                'events' => $events['events'] ?? [],
                'ads' => [
                    [
                        'position' => 'top',
                        'image' => 'https://via.placeholder.com/970x90/ffcc00/000000?text=Advertise+Here',
                        'link' => 'https://www.jumia.com.ng',
                    ],
                    [
                        'position' => 'sidebar',
                        'image' => 'https://via.placeholder.com/300x600/33cc33/ffffff?text=Sidebar+Ad',
                        'link' => 'https://www.konga.com',
                    ],
                    [
                        'position' => 'inline',
                        'image' => 'https://via.placeholder.com/728x90/ff6600/ffffff?text=Sponsored+Ad',
                        'link' => 'https://www.opay.ng',
                    ],
                ],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => 'Failed to fetch news: ' . $e->getMessage(),
            ], 500);
        }
    }
}
