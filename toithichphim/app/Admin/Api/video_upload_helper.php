<?php

if (!function_exists('admin_normalize_legacy_video_link')) {
    function admin_normalize_legacy_video_link($linkRaw) {
        $linkRaw = trim((string)$linkRaw);

        if ($linkRaw === '') {
            return '';
        }

        if (strpos($linkRaw, '<iframe') !== false) {
            preg_match('/src="([^"]+)"/', $linkRaw, $match);
            return $match[1] ?? $linkRaw;
        }

        if (strpos($linkRaw, 'watch?v=') !== false) {
            $embedLink = str_replace('watch?v=', 'embed/', $linkRaw);
            return explode('&', $embedLink)[0];
        }

        return $linkRaw;
    }
}

if (!function_exists('admin_handle_movie_video_upload')) {
    function admin_handle_movie_video_upload($file, $movieName) {
        if (!isset($file) || !is_array($file) || !isset($file['error'])) {
            return [
                'status' => 'empty'
            ];
        }

        if ((int)$file['error'] === UPLOAD_ERR_NO_FILE) {
            return [
                'status' => 'empty'
            ];
        }

        if ((int)$file['error'] !== UPLOAD_ERR_OK) {
            return [
                'status' => 'error',
                'message' => 'Tải video thất bại. Vui lòng thử lại.'
            ];
        }

        $maxSize = 500 * 1024 * 1024; // 500MB
        if ((int)$file['size'] <= 0) {
            return [
                'status' => 'error',
                'message' => 'File video không hợp lệ.'
            ];
        }

        if ((int)$file['size'] > $maxSize) {
            return [
                'status' => 'error',
                'message' => 'Video vượt quá dung lượng cho phép 500MB.'
            ];
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExtensions = ['mp4'];
        if (!in_array($extension, $allowedExtensions, true)) {
            return [
                'status' => 'error',
                'message' => 'Chỉ chấp nhận file video định dạng MP4.'
            ];
        }

        $mimeType = '';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
            if ($finfo) {
                finfo_close($finfo);
            }
        } elseif (function_exists('mime_content_type')) {
            $mimeType = (string) mime_content_type($file['tmp_name']);
        }

        $allowedMimeTypes = ['video/mp4', 'application/mp4', 'video/x-m4v'];
        if ($mimeType !== '' && !in_array($mimeType, $allowedMimeTypes, true)) {
            return [
                'status' => 'error',
                'message' => 'File tải lên không đúng định dạng video MP4 hợp lệ.'
            ];
        }

        $uploadDir = dirname(__DIR__, 3) . '/uploads/videos';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
            return [
                'status' => 'error',
                'message' => 'Không thể tạo thư mục lưu video.'
            ];
        }

        $safeMovieName = preg_replace('/[^a-z0-9]+/i', '-', trim((string)$movieName));
        $safeMovieName = trim((string)$safeMovieName, '-');
        if ($safeMovieName === '') {
            $safeMovieName = 'movie';
        }

        try {
            $uniqueSuffix = date('YmdHis') . '-' . bin2hex(random_bytes(4));
        } catch (Exception $e) {
            $uniqueSuffix = date('YmdHis') . '-' . mt_rand(1000, 9999);
        }

        $fileName = strtolower($safeMovieName . '-' . $uniqueSuffix . '.' . $extension);
        $targetPath = $uploadDir . '/' . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            return [
                'status' => 'error',
                'message' => 'Không thể lưu file video lên máy chủ.'
            ];
        }

        return [
            'status' => 'success',
            'path' => 'uploads/videos/' . $fileName,
            'full_path' => $targetPath
        ];
    }
}

if (!function_exists('admin_ini_size_to_bytes')) {
    function admin_ini_size_to_bytes($value) {
        $value = trim((string) $value);
        if ($value === '') {
            return 0;
        }

        $unit = strtolower(substr($value, -1));
        $number = (float) $value;

        switch ($unit) {
            case 'g':
                $number *= 1024;
            case 'm':
                $number *= 1024;
            case 'k':
                $number *= 1024;
                break;
        }

        return (int) $number;
    }
}

if (!function_exists('admin_validate_upload_request_size')) {
    function admin_validate_upload_request_size() {
        $contentLength = isset($_SERVER['CONTENT_LENGTH']) ? (int) $_SERVER['CONTENT_LENGTH'] : 0;
        if ($contentLength <= 0) {
            return;
        }

        $postMaxSize = admin_ini_size_to_bytes(ini_get('post_max_size'));
        if ($postMaxSize > 0 && $contentLength > $postMaxSize) {
            throw new RuntimeException(
                'File tải lên vượt quá giới hạn máy chủ. post_max_size hiện tại là ' . ini_get('post_max_size') .
                '. Hãy tăng post_max_size và upload_max_filesize trong php.ini rồi khởi động lại server.'
            );
        }
    }
}
