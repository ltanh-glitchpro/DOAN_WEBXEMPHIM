<?php

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../Services/VoiceSearchService.php';

class VoiceSearchController extends Controller
{
    private $voiceSearchService;
    private $speechConfig;

    public function __construct()
    {
        $this->voiceSearchService = new VoiceSearchService();
        $this->speechConfig = require __DIR__ . '/../../config/speech.php';
    }

    public function handle()
    {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode([
                'status' => 'error',
                'message' => 'Method khong duoc ho tro.'
            ]);
            return;
        }

        try {
            $transcript = isset($_POST['transcript']) ? $_POST['transcript'] : '';
            $audio = isset($_FILES['audio']) ? $_FILES['audio'] : null;

            $this->validateInput($audio, $transcript);
            $result = $this->voiceSearchService->search($audio, $transcript);

            echo json_encode([
                'status' => 'success',
                'transcript' => $result['transcript'],
                'count' => count($result['data']),
                'data' => $result['data'],
            ]);
        } catch (RuntimeException $exception) {
            http_response_code(422);
            echo json_encode([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ]);
        } catch (Throwable $throwable) {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Khong the xu ly tim kiem bang giong noi.',
            ]);
        }
    }

    private function validateInput($audio, $transcript)
    {
        $transcript = trim((string) $transcript);
        if ($transcript !== '') {
            return;
        }

        if (!$audio || !isset($audio['tmp_name']) || $audio['error'] === UPLOAD_ERR_NO_FILE) {
            throw new RuntimeException('Vui long gui audio hoac transcript.');
        }

        if ((int) $audio['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Tai file audio that bai.');
        }

        if (!empty($this->speechConfig['max_upload_size']) && (int) $audio['size'] > (int) $this->speechConfig['max_upload_size']) {
            throw new RuntimeException('File audio vuot qua gioi han cho phep.');
        }

        $mimeType = isset($audio['type']) ? strtolower((string) $audio['type']) : '';
        $allowed = isset($this->speechConfig['allowed_mime_types']) ? $this->speechConfig['allowed_mime_types'] : [];
        if ($mimeType !== '' && !in_array($mimeType, $allowed, true)) {
            throw new RuntimeException('Dinh dang audio chua duoc ho tro.');
        }
    }
}
