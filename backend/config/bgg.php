<?php

return [

    // Bearer token for the BoardGameGeek XML API (https://boardgamegeek.com/applications).
    'token' => env('BGG_TOKEN'),

    'base_url' => env('BGG_BASE_URL', 'https://boardgamegeek.com'),

    // BGG's web API, read only for the gallery photos GeekList entries embed (the XML API
    // gives just their ids). Set BGG_SYNC_PHOTOS=false to skip it.
    'web_api_url' => env('BGG_WEB_API_URL', 'https://api.geekdo.com/api'),
    'sync_photos' => (bool) env('BGG_SYNC_PHOTOS', true),

    // The "3D Prints for Board Games" GeekList the insert catalog is built from.
    'geeklist_id' => (int) env('BGG_GEEKLIST_ID', 186909),

    // Re-read the GeekList once it is older than this.
    'geeklist_ttl_hours' => (int) env('BGG_GEEKLIST_TTL_HOURS', 24),

    // Fetch a user's collection again once it is older than this.
    'collection_ttl_hours' => (int) env('BGG_COLLECTION_TTL_HOURS', 6),

    // Game details (players, weight, rank...) are refreshed after this many days.
    'game_details_ttl_days' => (int) env('BGG_GAME_DETAILS_TTL_DAYS', 30),

    // Minimum gap between two requests to BGG, shared by every worker.
    'min_request_interval_ms' => (int) env('BGG_MIN_REQUEST_INTERVAL_MS', 2000),

    // The thing endpoint accepts at most this many ids per request.
    'thing_batch_size' => 20,

    // Collection syncs one client IP may start per minute (new lookups and refreshes).
    'syncs_per_minute' => (int) env('BGG_SYNCS_PER_MINUTE', 10),

    // Collection syncs everyone together may start per minute.
    'syncs_per_minute_total' => (int) env('BGG_SYNCS_PER_MINUTE_TOTAL', 60),

    'timeout_seconds' => (int) env('BGG_TIMEOUT_SECONDS', 60),

];
