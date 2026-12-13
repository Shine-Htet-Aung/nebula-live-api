<?php

namespace App\Shared\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;

class HealthController
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'application' => config('app.name'),
            'status' => 'healthy',
        ]);
    }
}
