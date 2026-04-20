<?php

require_once __DIR__ . '/../Repositories/MovieRepository.php';

class VoiceSearchService
{
    private $movieRepository;
    private $speechConfig;

    public function __construct()
    {
        $this->movieRepository = new MovieRepository();
        $this->speechConfig = require __DIR__ . '/../../config/speech.php';
    }

    public function search($audioFile, $transcript)
    {
        $transcript = trim((string) $transcript);

        if ($transcript === '' && $audioFile) {
            $transcript = $this->transcribeAudio($audioFile);
        }

        $transcript = $this->normalizeTranscript($transcript);
        if ($transcript === '') {
            throw new RuntimeException('Khong the nhan dien noi dung tim kiem.');
        }

        return [
            'transcript' => $transcript,
            'data' => $this->movieRepository->searchByKeyword($transcript, 20),
        ];
    }

    private function transcribeAudio($audioFile)
    {
        if (empty($this->speechConfig['api_key'])) {
            throw new RuntimeException('Chua cau hinh API key cho speech-to-text.');
        }

        if (!function_exists('curl_init')) {
            throw new RuntimeException('May chu chua bat extension cURL.');
        }

        $ch = curl_init($this->speechConfig['endpoint']);
        $postFields = [
            'file' => new CURLFile(
                $audioFile['tmp_name'],
                !empty($audioFile['type']) ? $audioFile['type'] : 'application/octet-stream',
                !empty($audioFile['name']) ? $audioFile['name'] : 'voice-search.webm'
            ),
            'model' => $this->speechConfig['model'],
        ];

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => (int) $this->speechConfig['timeout'],
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->speechConfig['api_key'],
            ],
        ]);

        $response = curl_exec($ch);
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException('Khong goi duoc speech API: ' . $error);
        }

        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = json_decode($response, true);
        if ($httpCode >= 400) {
            $message = isset($decoded['error']['message']) ? $decoded['error']['message'] : 'Speech API tra ve loi.';
            throw new RuntimeException($message);
        }

        $text = isset($decoded['text']) ? $decoded['text'] : '';
        if (trim($text) === '') {
            throw new RuntimeException('Speech API khong tra ve transcript hop le.');
        }

        return $text;
    }

    private function normalizeTranscript($transcript)
    {
        $transcript = trim((string) $transcript);
        $transcript = preg_replace('/\s+/u', ' ', $transcript);
        $transcript = preg_replace('/^[,.\-:;!?]+|[,.\-:;!?]+$/u', '', $transcript);

        return trim($transcript);
    }
}
