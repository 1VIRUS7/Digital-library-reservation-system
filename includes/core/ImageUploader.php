<?php
/**
 * ImageUploader - saves a book cover safely:
 * checks the real file type (not only the extension), the size,
 * and stores it under a new unique name.
 */
class ImageUploader
{
    private string $error = '';

    /** Returns the saved file name, or null (then read error()). No file chosen = null with no error. */
    public function upload(?array $file, string $prefix = 'cover'): ?string
    {
        $this->error = '';
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $this->error = $file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE
                ? 'The image is too big.'
                : 'The image could not be uploaded. Please try again.';
            return null;
        }
        if ($file['size'] > COVER_MAX_SIZE) {
            $this->error = 'The image must be ' . (COVER_MAX_SIZE / 1024 / 1024) . ' MB or smaller.';
            return null;
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(COVER_TYPES[$mime]) || @getimagesize($file['tmp_name']) === false) {
            $this->error = 'The cover must be a JPG, PNG, WEBP or GIF image.';
            return null;
        }
        if (!is_dir(COVER_DIR) && !mkdir(COVER_DIR, 0775, true)) {
            $this->error = 'The upload folder is missing.';
            return null;
        }
        $name = $prefix . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . COVER_TYPES[$mime];
        if (!move_uploaded_file($file['tmp_name'], COVER_DIR . $name)) {
            $this->error = 'The image could not be saved.';
            return null;
        }
        return $name;
    }

    public function error(): string
    {
        return $this->error;
    }

    public function hasError(): bool
    {
        return $this->error !== '';
    }

    /** Removes an old cover file (only plain file names inside the covers folder). */
    public static function delete(?string $name): void
    {
        if ($name && basename($name) === $name && is_file(COVER_DIR . $name)) {
            @unlink(COVER_DIR . $name);
        }
    }
}
