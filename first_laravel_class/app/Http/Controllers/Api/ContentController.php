<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class ContentController extends Controller
{
    public function index(Request $request)
    {
        // cache key based on query to allow category/search caching
        $cacheKey = 'content:' . md5(json_encode($request->query()));

        // cache for 90 seconds (adjust to your needs)
        return Cache::remember($cacheKey, 90, function () use ($request) {
            $mediastackKey = env('MEDIASTACK_API_KEY', 'e5a54d01a3787d74f3ab3e6ba99da45c');
            $gnewsKey = env('GNEWS_API_KEY', 'deb227630de271ee831e6f94476315fc');
            $predictKey = env('PREDICTHQ_API_KEY', 'uXS1DmkMluikFHbuIjrN8H_dI36nKIxcpNLBQswY');

            // build mediastack params
            $msParams = [
                'access_key' => $mediastackKey,
                'countries' => 'ng',
                'sort' => 'published_desc',
                'limit' => 12,
            ];

            if ($request->query('keywords')) {
                $msParams['keywords'] = $request->query('keywords');
            }
            if ($request->query('categories')) {
                $msParams['categories'] = $request->query('categories');
            }

            // 1️⃣ Fetch from Mediastack
            $mediastack = Http::get('http://api.mediastack.com/v1/news', $msParams);
            $msJson = $mediastack->successful() ? $mediastack->json() : ['data' => []];

            // 2️⃣ Fetch from GNews (backup)
            $gnewsJson = [];
            if ($gnewsKey) {
                try {
                    $gnews = Http::get('https://gnews.io/api/v4/top-headlines', [
                        'token' => $gnewsKey,
                        'lang' => 'en',
                        'country' => 'ng',
                        'max' => 12,
                    ]);
                    $gnewsJson = $gnews->successful() ? $gnews->json() : [];
                } catch (\Exception $e) {
                    $gnewsJson = [];
                }
            }

            // Normalize both sources into a single list
            $normalized = collect($msJson['data'] ?? [])->map(fn($i) => [
                'title' => $i['title'] ?? null,
                'description' => $i['description'] ?? null,
                'url' => $i['url'] ?? null,
                'image' => $i['image'] ?? null,
                'source' => is_array($i['source']) ? ($i['source']['name'] ?? $i['source']['url']) : $i['source'],
                'published_at' => $i['published_at'] ?? null,
                'category' => $i['category'] ?? null,
            ]);

            $gnewsArticles = collect($gnewsJson['articles'] ?? [])->map(fn($i) => [
                'title' => $i['title'] ?? null,
                'description' => $i['description'] ?? null,
                'url' => $i['url'] ?? null,
                'image' => $i['image'] ?? null,
                'source' => $i['source']['name'] ?? null,
                'published_at' => $i['publishedAt'] ?? null,
                'category' => null,
            ]);

            $merged = $normalized
                ->merge($gnewsArticles)
                ->unique('url')
                ->sortByDesc('published_at')
                ->values()
                ->take(20);

            // 3️⃣ Events (PredictHQ)
            $events = [];
            if ($predictKey) {
                try {
                    // Fetch both upcoming and past events
                    $upcomingEvRes = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $predictKey,
                    ])->get('https://api.predicthq.com/v1/events/', [
                        'country' => 'NG',
                        'active' => 'true',
                        'limit' => 15,
                        'sort' => 'start',
                        'start.gte' => now()->format('Y-m-d'),
                    ]);

                    $pastEvRes = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $predictKey,
                    ])->get('https://api.predicthq.com/v1/events/', [
                        'country' => 'NG',
                        'active' => 'false',
                        'limit' => 15,
                        'sort' => '-start',
                        'start.lt' => now()->format('Y-m-d'),
                    ]);

                    $allEvents = collect([]);

                    if ($upcomingEvRes->successful()) {
                        $upcomingJson = $upcomingEvRes->json();
                        $allEvents = $allEvents->merge($upcomingJson['results'] ?? []);
                    }

                    if ($pastEvRes->successful()) {
                        $pastJson = $pastEvRes->json();
                        $allEvents = $allEvents->merge($pastJson['results'] ?? []);
                    }

                    // If no events found at all, add sample events with rich details
                    if ($allEvents->isEmpty()) {
                        $sampleEvents = [
                            [
                                'id' => 'sample1',
                                'title' => 'Lagos Tech Week',
                                'description' => 'Annual technology conference featuring the latest innovations in AI, blockchain, and Nigerian tech ecosystem. Network with industry leaders, attend workshops, and discover investment opportunities.',
                                'start' => now()->addDays(rand(-30, 30))->format('Y-m-d\TH:i:s\Z'),
                                'category' => 'conferences',
                                'labels' => ['technology', 'innovation', 'networking'],
                                'entities' => [['name' => 'Landmark Centre, Lagos']],
                                'image' => 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=800&h=400&fit=crop',
                                'venue' => [
                                    'name' => 'Landmark Centre',
                                    'address' => 'Plot 2 & 3, Water Corporation Road, Victoria Island, Lagos',
                                    'image' => 'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?w=800&h=400&fit=crop',
                                    'location' => [
                                        'lat' => 6.4281,
                                        'lon' => 3.4219
                                    ],
                                    'amenities' => ['Parking', 'Wi-Fi', 'Accessibility', 'Air Conditioning'],
                                    'capacity' => '2,000'
                                ],
                                'ticket_url' => 'https://maps.google.com/?q=Landmark+Centre+Lagos',
                                'organizer' => 'Lagos Tech Foundation',
                                'featured' => true
                            ],
                            [
                                'id' => 'sample2',
                                'title' => 'Nigerian Music Festival',
                                'description' => 'Experience the biggest celebration of Nigerian music and culture. Features live performances from top artists, traditional music showcase, and cultural exhibitions. Food vendors and cultural displays available.',
                                'start' => now()->addDays(rand(-30, 30))->format('Y-m-d\TH:i:s\Z'),
                                'category' => 'concerts',
                                'labels' => ['music', 'culture', 'entertainment'],
                                'entities' => [['name' => 'Tafawa Balewa Square, Lagos']],
                                'image' => 'https://images.unsplash.com/photo-1459749411175-04bf5292ceea?w=800&h=400&fit=crop',
                                'venue' => [
                                    'name' => 'Tafawa Balewa Square',
                                    'address' => 'TBS, Lagos Island, Lagos',
                                    'image' => 'https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?w=800&h=400&fit=crop',
                                    'location' => [
                                        'lat' => 6.4498,
                                        'lon' => 3.4019
                                    ],
                                    'amenities' => ['Open Air', 'Food Vendors', 'Security', 'First Aid'],
                                    'capacity' => '50,000'
                                ],
                                'ticket_url' => 'https://maps.google.com/?q=Tafawa+Balewa+Square+Lagos',
                                'organizer' => 'Nigerian Arts & Culture Board',
                                'featured' => true
                            ],
                            [
                                'id' => 'sample3',
                                'title' => 'Contemporary Art Exhibition',
                                'description' => 'Discover amazing works from Nigeria\'s emerging artists. Exhibition features paintings, sculptures, digital art, and interactive installations. Special guided tours and artist meet-and-greets available.',
                                'start' => now()->addDays(rand(-30, 30))->format('Y-m-d\TH:i:s\Z'),
                                'category' => 'exhibitions',
                                'labels' => ['art', 'culture', 'exhibition'],
                                'entities' => [['name' => 'Nike Art Gallery, Lagos']],
                                'image' => 'https://images.unsplash.com/photo-1594388384563-0b6914de1f60?w=800&h=400&fit=crop',
                                'venue' => [
                                    'name' => 'Nike Art Gallery',
                                    'address' => '2, Nike Art Gallery Road, Lekki Phase I, Lagos',
                                    'image' => 'https://images.unsplash.com/photo-1577083552431-6e5fd75a9260?w=800&h=400&fit=crop',
                                    'location' => [
                                        'lat' => 6.4698,
                                        'lon' => 3.4819
                                    ],
                                    'amenities' => ['Gallery Shop', 'Guided Tours', 'Cafe', 'Parking'],
                                    'capacity' => '500'
                                ],
                                'ticket_url' => 'https://maps.google.com/?q=Nike+Art+Gallery+Lagos',
                                'organizer' => 'Lagos Art Council',
                                'featured' => false
                            ],
                            [
                                'id' => 'sample4',
                                'title' => 'Food & Cultural Festival',
                                'description' => 'Celebrate Nigeria\'s diverse culinary heritage! Sample traditional dishes from all regions, watch cooking demonstrations, and enjoy cultural performances. Kids activities and cooking workshops available.',
                                'start' => now()->addDays(rand(-30, 30))->format('Y-m-d\TH:i:s\Z'),
                                'category' => 'festivals',
                                'labels' => ['food', 'culture', 'family'],
                                'entities' => [['name' => 'Muri Okunola Park, Lagos']],
                                'image' => 'https://images.unsplash.com/photo-1555939594-58d7cb561ad1?w=800&h=400&fit=crop',
                                'venue' => [
                                    'name' => 'Muri Okunola Park',
                                    'address' => 'Muri Okunola Street, Victoria Island, Lagos',
                                    'image' => 'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?w=800&h=400&fit=crop',
                                    'location' => [
                                        'lat' => 6.4321,
                                        'lon' => 3.4241
                                    ],
                                    'amenities' => ['Food Stalls', 'Seating Areas', 'Kids Zone', 'Restrooms'],
                                    'capacity' => '3,000'
                                ],
                                'ticket_url' => 'https://maps.google.com/?q=Muri+Okunola+Park+Lagos',
                                'organizer' => 'Nigerian Culinary Association',
                                'featured' => true
                            ]
                        ];
                        $allEvents = collect($sampleEvents);
                    }

                    $events = $allEvents;

                    // Process events (both current or past) with rich details
                    $events = $events->map(function($e) {
                        // Generate a dynamic event image based on category/title
                        $eventType = $e['category'] ?? 'general';
                        $imageText = urlencode($e['title'] ?? 'Event');
                        $colors = [
                            'conferences' => '2563eb/ffffff', // Blue
                            'concerts' => 'dc2626/ffffff',    // Red
                            'festivals' => '059669/ffffff',   // Green
                            'performing-arts' => '7c3aed/ffffff', // Purple
                            'sports' => 'f59e0b/ffffff',      // Orange
                            'expos' => 'db2777/ffffff',       // Pink
                            'default' => '4b5563/ffffff'      // Gray
                        ];
                        $colorScheme = $colors[$eventType] ?? $colors['default'];
                        
                        // Get venue details
                        $venueName = $e['entities'][0]['name'] ?? ($e['venue']['name'] ?? ($e['location_name'] ?? 'Location TBA'));
                        $venueAddress = $e['venue']['address'] ?? ($e['address'] ?? ($e['location']['address'] ?? null));
                        $venueCity = $e['venue']['city'] ?? ($e['city'] ?? 'Nigeria');
                        
                        // Generate map URL for the venue
                        $mapUrl = 'https://maps.google.com/?q=' . urlencode($venueName . ' ' . ($venueAddress ?? '') . ' ' . $venueCity);
                        
                        // Get or generate venue image based on category
                        $venueImages = [
                            'conferences' => 'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?w=800&h=400&fit=crop',
                            'concerts' => 'https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?w=800&h=400&fit=crop',
                            'festivals' => 'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?w=800&h=400&fit=crop',
                            'performing-arts' => 'https://images.unsplash.com/photo-1577083552431-6e5fd75a9260?w=800&h=400&fit=crop',
                            'sports' => 'https://images.unsplash.com/photo-1495555961986-6d4c1ecb7be3?w=800&h=400&fit=crop',
                            'default' => 'https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?w=800&h=400&fit=crop'
                        ];
                        
                        return [
                            'id' => $e['id'] ?? null,
                            'title' => $e['title'] ?? 'Untitled Event',
                            'description' => $e['description'] ?? 'No description available',
                            'url' => $e['url'] ?? $mapUrl, // Use map URL as fallback
                            'start' => $e['start'] ?? null,
                            'end' => $e['end'] ?? null,
                            'image' => $e['image'] ?? "https://via.placeholder.com/800x400/{$colorScheme}?text={$imageText}",
                            'venue' => [
                                'name' => $venueName,
                                'address' => $venueAddress,
                                'city' => $venueCity,
                                'image' => $e['venue']['image'] ?? $venueImages[$eventType] ?? $venueImages['default'],
                                'location' => [
                                    'lat' => $e['location'][0] ?? ($e['venue']['location']['lat'] ?? null),
                                    'lon' => $e['location'][1] ?? ($e['venue']['location']['lon'] ?? null)
                                ],
                                'amenities' => $e['venue']['amenities'] ?? ['Parking', 'Security', 'Restrooms'],
                                'map_url' => $mapUrl
                            ],
                            'category' => $eventType,
                            'status' => $e['status'] ?? 'scheduled',
                            'labels' => $e['labels'] ?? [],
                            'is_past' => strtotime($e['start']) < time(),
                            'organizer' => $e['organizer'] ?? [
                                'name' => $e['entities'][0]['name'] ?? 'Event Organizer',
                                'description' => 'Event organizer in ' . $venueCity
                            ],
                            'featured' => $e['featured'] ?? ($eventType === 'conferences' || $eventType === 'festivals'),
                            'ticket_url' => $e['ticket_url'] ?? $mapUrl
                        ];
                    })->values()->take(12)->toArray();

                } catch (\Exception $ex) {
                    $events = [];
                }
            }

            // 4️⃣ Ads with clear labeling and rich details
            $ads = [
                [
                    'position' => 'top',
                    'title' => 'Premium Shopping Deals',
                    'description' => 'Discover amazing deals on Jumia',
                    'image' => 'https://images.unsplash.com/photo-1607082349566-187342175e2f?w=970&h=90&fit=crop',
                    'fallback_image' => 'https://images.unsplash.com/photo-1607082349566-187342175e2f?w=970&h=90&fit=crop',
                    'link' => 'https://jumia.com.ng',
                    'size' => '970x90',
                    'theme' => 'light',
                    'ad_label' => [
                        'text' => 'SPONSORED',
                        'position' => 'top-right',
                        'style' => [
                            'background' => 'rgba(0, 0, 0, 0.7)',
                            'color' => '#ffffff',
                            'padding' => '4px 8px',
                            'border_radius' => '4px'
                        ]
                    ],
                    'sponsor' => [
                        'name' => 'Jumia Nigeria',
                        'logo' => 'https://logo.clearbit.com/jumia.com.ng',
                        'verified' => true
                    ]
                ],
                [
                    'position' => 'sidebar',
                    'title' => 'Special Offers',
                    'description' => 'Exclusive deals on Konga',
                    'image' => 'https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da?w=300&h=600&fit=crop',
                    'fallback_image' => 'https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da?w=300&h=600&fit=crop',
                    'link' => 'https://konga.com',
                    'size' => '300x600',
                    'theme' => 'dark',
                    'ad_label' => [
                        'text' => 'ADVERTISEMENT',
                        'position' => 'top-left',
                        'style' => [
                            'background' => 'rgba(255, 255, 255, 0.9)',
                            'color' => '#000000',
                            'padding' => '4px 8px',
                            'border_radius' => '4px'
                        ]
                    ],
                    'sponsor' => [
                        'name' => 'Konga Online Shopping',
                        'logo' => 'https://logo.clearbit.com/konga.com',
                        'verified' => true
                    ]
                ],
                [
                    'position' => 'inline',
                    'title' => 'Quick Payments',
                    'description' => 'Fast and secure with OPay',
                    'image' => 'https://images.unsplash.com/photo-1556742502-ec7c0e9f34b1?w=728&h=90&fit=crop',
                    'fallback_image' => 'https://images.unsplash.com/photo-1556742502-ec7c0e9f34b1?w=728&h=90&fit=crop',
                    'link' => 'https://opay.ng',
                    'size' => '728x90',
                    'theme' => 'dark',
                    'ad_label' => [
                        'text' => 'SPONSORED CONTENT',
                        'position' => 'top-right',
                        'style' => [
                            'background' => 'rgba(0, 0, 0, 0.8)',
                            'color' => '#ffffff',
                            'padding' => '4px 8px',
                            'border_radius' => '4px'
                        ]
                    ],
                    'sponsor' => [
                        'name' => 'OPay Digital Services',
                        'logo' => 'https://logo.clearbit.com/opay.ng',
                        'verified' => true
                    ]
                ],
                [
                    'position' => 'bottom',
                    'title' => 'Business Solutions',
                    'description' => 'Power your business with Flutterwave',
                    'image' => 'https://images.unsplash.com/photo-1556740758-90de374c12ad?w=970&h=90&fit=crop',
                    'fallback_image' => 'https://images.unsplash.com/photo-1556740758-90de374c12ad?w=970&h=90&fit=crop',
                    'link' => 'https://flutterwave.com',
                    'size' => '970x90',
                    'theme' => 'dark',
                    'ad_label' => [
                        'text' => 'PROMOTED',
                        'position' => 'top-left',
                        'style' => [
                            'background' => 'rgba(255, 255, 255, 0.9)',
                            'color' => '#000000',
                            'padding' => '4px 8px',
                            'border_radius' => '4px'
                        ]
                    ],
                    'sponsor' => [
                        'name' => 'Flutterwave',
                        'logo' => 'https://logo.clearbit.com/flutterwave.com',
                        'verified' => true
                    ]
                ]
            ];

            // ✅ Final combined JSON response
            return response()->json([
                'news' => $merged,
                'events' => $events,
                'ads' => $ads,
            ]);
        });
    }
}
