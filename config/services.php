<?php

return [
    'postmark' => ['key' => env('POSTMARK_API_KEY')],
    'resend' => ['key' => env('RESEND_API_KEY')],
    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
    'sportscore' => [
        'fixtures_base_url' => env('SPORT_SCORE_FIXTURES_URL', 'https://sportscore.com/api/v1/'),
        'base_url' => env('SPORT_SCORE_URL'),
        'timeout' => (int) env('SPORT_SCORE_TIMEOUT', 15),
        'connect_timeout' => (int) env('SPORT_SCORE_CONNECT_TIMEOUT', 5),
        'cache_seconds' => (int) env('SPORT_SCORE_CACHE_SECONDS', 60),
        'limit' => (int) env('SPORT_SCORE_MATCH_LIMIT', 50),
        'source' => env('SPORT_SCORE_SOURCE', 'nebula-live'),
    ],
];
