<?php

class FileUpload {
    private const MAX_FILE_SIZE = 2 * 1024 * 1024; // 2MB
    private const ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];
    
    /**
     * Upload an image file
     * 
     * @param array $file The $_FILES array element (e.g., $_FILES['productImage'])
     * @param string $uploadDir The directory to upload to (relative to public/, e.g., 'uploads/products')
     * @return array ['success' => bool, 'path' => string|null, 'error' => string|null]
     */
    public static function uploadImage($file, $uploadDir = 'uploads') {
        // Validate file was uploaded
        if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return ['success' => false, 'path' => null, 'error' => 'No file uploaded'];
        }

        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'path' => null, 'error' => self::getUploadErrorMessage($file['error'])];
        }

        // Validate file size
        if ($file['size'] > self::MAX_FILE_SIZE) {
            return ['success' => false, 'path' => null, 'error' => 'File size exceeds maximum allowed size of 2MB'];
        }

        // Validate MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, self::ALLOWED_IMAGE_TYPES)) {
            return ['success' => false, 'path' => null, 'error' => 'Invalid file type. Only JPG, PNG, and WEBP are allowed'];
        }

        // Validate file extension
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, self::ALLOWED_EXTENSIONS)) {
            return ['success' => false, 'path' => null, 'error' => 'Invalid file extension'];
        }

        // Create upload directory if it doesn't exist
        $publicDir = __DIR__ . '/../../public/' . $uploadDir;
        if (!file_exists($publicDir)) {
            if (!mkdir($publicDir, 0755, true)) {
                return ['success' => false, 'path' => null, 'error' => 'Failed to create upload directory'];
            }
        }

        // Generate unique filename
        $filename = self::generateUniqueFilename($extension);
        $targetPath = $publicDir . '/' . $filename;

        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            return ['success' => false, 'path' => null, 'error' => 'Failed to move uploaded file'];
        }

        // Return web-accessible path
        $webPath = '/public/' . $uploadDir . '/' . $filename;
        return ['success' => true, 'path' => $webPath, 'error' => null];
    }

    /**
     * Delete an uploaded file
     * 
     * @param string $path The web path (e.g., '/public/uploads/products/file.jpg')
     * @return bool Success status
     */
    public static function deleteFile($path) {
        if (empty($path)) {
            return false;
        }

        // Convert web path to filesystem path
        $filePath = __DIR__ . '/../../' . ltrim($path, '/');
        
        if (file_exists($filePath) && is_file($filePath)) {
            return unlink($filePath);
        }

        return false;
    }

    /**
     * Generate a unique filename
     * 
     * @param string $extension File extension
     * @return string Unique filename
     */
    private static function generateUniqueFilename($extension) {
        return uniqid('img_', true) . '_' . time() . '.' . $extension;
    }

    /**
     * Get human-readable error message for upload errors
     * 
     * @param int $errorCode PHP upload error code
     * @return string Error message
     */
    private static function getUploadErrorMessage($errorCode) {
        switch ($errorCode) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'File size exceeds maximum allowed';
            case UPLOAD_ERR_PARTIAL:
                return 'File was only partially uploaded';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Missing temporary folder';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Failed to write file to disk';
            case UPLOAD_ERR_EXTENSION:
                return 'Upload blocked by PHP extension';
            default:
                return 'Unknown upload error';
        }
    }

    /**
     * Validate image dimensions (optional)
     * 
     * @param array $file The $_FILES array element
     * @param int $maxWidth Maximum width in pixels
     * @param int $maxHeight Maximum height in pixels
     * @return array ['valid' => bool, 'error' => string|null]
     */
    public static function validateImageDimensions($file, $maxWidth = 2000, $maxHeight = 2000) {
        $imageInfo = getimagesize($file['tmp_name']);
        
        if ($imageInfo === false) {
            return ['valid' => false, 'error' => 'Invalid image file'];
        }

        list($width, $height) = $imageInfo;

        if ($width > $maxWidth || $height > $maxHeight) {
            return ['valid' => false, 'error' => "Image dimensions exceed maximum allowed ({$maxWidth}x{$maxHeight}px)"];
        }

        return ['valid' => true, 'error' => null];
    }
}

?>
