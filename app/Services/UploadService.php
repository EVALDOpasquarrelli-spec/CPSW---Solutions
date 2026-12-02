<?php

declare(strict_types=1);

namespace Lirandzu\Services;

use RuntimeException;

final class UploadService
{
    private const TYPES = [
        'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'], 'webp' => ['image/webp'],
        'pdf' => ['application/pdf'],
    ];

    public static function save(array $file, string $bucket, bool $imagesOnly = false): ?array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) throw new RuntimeException('O ficheiro não foi recebido corretamente.');
        $max = (int) config('upload_max_bytes', 5242880);
        if ((int) ($file['size'] ?? 0) < 1 || (int) $file['size'] > $max) throw new RuntimeException('O ficheiro excede o limite permitido (5 MB).');
        $original = basename((string) ($file['name'] ?? 'ficheiro'));
        $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if (!isset(self::TYPES[$extension]) || ($imagesOnly && $extension === 'pdf')) throw new RuntimeException('Formato de ficheiro não permitido.');
        $tmp = (string) ($file['tmp_name'] ?? '');
        if (!is_uploaded_file($tmp)) throw new RuntimeException('Ficheiro de carregamento inválido.');
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: 'application/octet-stream';
        if (!in_array($mime, self::TYPES[$extension], true)) throw new RuntimeException('O conteúdo do ficheiro não corresponde à extensão informada.');
        $bucket = preg_replace('/[^a-z0-9_-]/i', '', $bucket) ?: 'misc';
        $relative = $bucket . '/' . bin2hex(random_bytes(24)) . '.' . $extension;
        $root = rtrim((string) config('storage_private'), '/');
        $destination = $root . '/' . $relative;
        if (!is_dir(dirname($destination)) && !mkdir(dirname($destination), 0700, true) && !is_dir(dirname($destination))) {
            throw new RuntimeException('Não foi possível preparar o armazenamento privado.');
        }
        if (!move_uploaded_file($tmp, $destination)) throw new RuntimeException('Não foi possível guardar o ficheiro.');
        chmod($destination, 0600);
        return ['original_name' => mb_substr($original, 0, 255), 'path' => $relative, 'mime' => $mime];
    }
}
