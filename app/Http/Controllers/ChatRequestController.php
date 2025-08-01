<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Http;
use GuzzleHttp\Promise;
use Illuminate\Http\Request;

class ChatRequestController extends Controller
{
   public function sendConcurrentRequests()
    {
        set_time_limit(0); // disable timeout limit

        $apiKey = config('services.bineric.key');
        $endpoint = 'https://api.bineric.com/api/v1/ai/chat/completions';

        $totalRequests = 1000;
        $batchSize = 50; // you can experiment with 25, 50, etc.
        $successful = 0;
        $failed = 0;

        for ($i = 0; $i < $totalRequests; $i += $batchSize) {
            $promises = [];

            for ($j = 0; $j < $batchSize && ($i + $j) < $totalRequests; $j++) {
                $promises[] = Http::withToken($apiKey)
                    ->withHeaders([
                        'Accept' => 'application/json',
                        'Content-Type' => 'application/json',
                    ])
                    ->async()
                    ->post($endpoint, [
                        "model" => "gpt-4",
                        "messages" => [
                            [
                                "role" => "user",
                                "content" => "hiii"
                            ]
                        ],
                        "options" => [
                            "language" => "nb-NO",
                            "voice" => "nb-NO-IselinNeural",
                            "pitch" => "+10%",
                            "rate" => "0.9",
                            "volume" => "+20%"
                        ]
                    ]);
            }

            // wait for current batch to finish
            $responses = Promise\Utils::settle($promises)->wait();

            foreach ($responses as $response) {
                if ($response['state'] === 'fulfilled') {
                    $successful++;
                } else {
                    $failed++;
                }
            }

            // Throttle to avoid rate limit
            sleep(2); // wait 2 seconds after each batch
        }

        return response()->json([
            'total_requests' => $totalRequests,
            'successful_responses' => $successful,
            'failed_responses' => $failed,
        ]);
    }

}
