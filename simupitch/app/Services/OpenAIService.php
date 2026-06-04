<?php
declare(strict_types=1);

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class OpenAIService {
    private Client $client;
    private string $apiKey;
    private string $whisperModel;

    public function __construct() {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        // In a real app, these should be securely injected or pulled from env through config
        $this->apiKey = $_ENV['OPENAI_API_KEY'] ?? getenv('OPENAI_API_KEY') ?? '';
        $this->whisperModel = $_ENV['WHISPER_MODEL'] ?? getenv('WHISPER_MODEL') ?? 'whisper-1';
        
        $this->client = new Client([
            'base_uri' => 'https://api.openai.com/v1/',
            'timeout'  => 60.0,
        ]);
    }

    public function transcribeAudio(string $filePath): string {
        if (empty($this->apiKey)) {
            return "Error: OPENAI_API_KEY no configurada. (Transcripción simulada porque falta la clave).";
        }

        if (!file_exists($filePath)) {
            return "Error: Archivo de audio no encontrado.";
        }

        try {
            $response = $this->client->request('POST', 'audio/transcriptions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiKey,
                ],
                'multipart' => [
                    [
                        'name'     => 'file',
                        'contents' => fopen($filePath, 'r'),
                        'filename' => basename($filePath)
                    ],
                    [
                        'name'     => 'model',
                        'contents' => $this->whisperModel
                    ],
                    [
                        'name'     => 'language',
                        'contents' => 'es' // Opcional: forzar a español
                    ]
                ]
            ]);

            $result = json_decode($response->getBody()->getContents(), true);
            return $result['text'] ?? '';
            
        } catch (GuzzleException $e) {
            // Log error
            return "Error en la transcripción: " . $e->getMessage();
        }
    }
}
