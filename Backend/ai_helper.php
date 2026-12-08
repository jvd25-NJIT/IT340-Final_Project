<?php

/* creates a reusable function that takes the Base64 encoded audio as well as the mime type */
function generateTranscriptAndNotes($audioBase64, $mimeType) {
    /* api key from a Google account, will paste on VM */
    $apiKey = getenv('GEMINI_API_KEY') ?: 'WILL_PASTE_GEMINI_API_KEY_HERE';

    /* converts common browser file type labels so that the Gemini API accepts */
    $mimeMap = [
        'audio/x-m4a'     => 'audio/m4a',
        'audio/mp4a-latm' => 'audio/m4a',
        'audio/mpeg'      => 'audio/mp3',
        'audio/x-wav'     => 'audio/wav',
        'audio/wave'      => 'audio/wav',
    ];
    $cleanMime = $mimeMap[strtolower($mimeType)] ?? $mimeType;

    /* builds the request package with the prompt, audio data, as well as how it outputs */
    $payload = [
        'contents' => [[
            'parts' => [
                [
                    'text' => 'Listen to this audio recording. Generate a clean, accurate full transcript '
                            . 'and concise AI notes (a short summary followed by key bullet points).'
                ],
                [
                    'inlineData' => [
                        'mimeType' => $cleanMime,
                        'data'     => $audioBase64,
                    ],
                ],
            ],
        ]],
        /* keeps AI reasoning fast and low-cost, tells Gemini to use JSON, and to return a transcript and notes*/
        'generationConfig' => [
            'thinkingConfig'   => ['thinkingLevel' => 'LOW'],
            'responseMimeType' => 'application/json',
            'responseSchema'   => [
                'type'       => 'OBJECT',
                'properties' => [
                    'transcript' => ['type' => 'STRING'],
                    'ai_notes'   => ['type' => 'STRING'],
                ],
                'required'   => ['transcript', 'ai_notes'],
            ],
        ],
    ];

    /* sets up the curl connection to Gemini's API endpoint */
    $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/gemini-4-hydrogen:generateContent');
    
    /* sets up a post request: return reply silently, wait up to 60 secs, pass the API key */
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'x-goog-api-key: ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload),
    ]);

    /* sends request and saves it into a variable */
    $response = curl_exec($ch);
    if ($response === false) {
        error_log('Gemini cURL error: ' . curl_error($ch));
        curl_close($ch);
        return ['transcript' => '', 'ai_notes' => ''];
    }
    curl_close($ch);

    /* decoding the reply */
    $apiData = json_decode($response, true);
    $rawJson = $apiData['candidates'][0]['content']['parts'][0]['text'] ?? '';
    $parsed  = json_decode($rawJson, true);

    /* if there is an error */
    if (!is_array($parsed)) {
        error_log('Gemini API error response: ' . $response);
        return ['transcript' => '', 'ai_notes' => ''];
    }

    return [
        'transcript' => $parsed['transcript'] ?? '',
        'ai_notes'   => $parsed['ai_notes'] ?? '',
    ];
}