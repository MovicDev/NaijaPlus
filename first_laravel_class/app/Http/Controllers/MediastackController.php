<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MediastackController extends Controller
{
    public function index(Request $request)
    {
        $params = [
            'access_key' => env('MEDIASTACK_KEY'),
            'countries'  => $request->query('countries'),
            'languages'  => $request->query('languages'),
            'categories' => $request->query('categories'),
            'keywords'   => $request->query('keywords'),
            'limit'      => $request->query('limit', 20),
            'offset'     => $request->query('offset'),
        ];

        // Remove null or empty values
        $params = array_filter($params, function ($v) {
            return $v !== null && $v !== '';
        });

        $response = Http::get(env('MEDIASTACK_BASE'), $params);

        if (!$response->successful()) {
            return response()->json([
                'error' => true,
                'message' => 'Failed to fetch news from Mediastack',
                'details' => $response->body(),
            ], $response->status());
        }

        return response()->json($response->json());
    }
}
