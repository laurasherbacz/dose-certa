<?php

namespace Source\Support;

use RuntimeException;

class Upload
{
    private const MAX_SIZE = 5242880;
    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(private string $directory)
    {
    }

    public function image(array $file): string
    {
        if (!isset($file['error'], $file['tmp_name'], $file['size'])
            || !is_int($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException($this->uploadError($file['error'] ?? UPLOAD_ERR_NO_FILE), 400);
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('O arquivo enviado não é válido.', 400);
        }
        if ($file['size'] < 1 || $file['size'] > self::MAX_SIZE) {
            throw new RuntimeException('A imagem deve ter no máximo 5 MB.', 400);
        }

        $imageInfo = getimagesize($file['tmp_name']);
        $mime = is_array($imageInfo) ? ($imageInfo['mime'] ?? '') : '';
        if (!isset(self::MIME_EXTENSIONS[$mime])) {
            throw new RuntimeException('Formato inválido. Envie uma imagem JPEG, PNG ou WEBP.', 400);
        }

        if (!is_dir($this->directory)
            && !mkdir($this->directory, 0755, true)
            && !is_dir($this->directory)) {
            throw new RuntimeException('Não foi possível preparar o armazenamento de imagens.', 500);
        }

        $filename = bin2hex(random_bytes(16)) . '.' . self::MIME_EXTENSIONS[$mime];
        if (!move_uploaded_file($file['tmp_name'], $this->directory . DIRECTORY_SEPARATOR . $filename)) {
            throw new RuntimeException('Não foi possível salvar a imagem enviada.', 500);
        }

        return $filename;
    }

    private function uploadError(mixed $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'A imagem excede o limite permitido.',
            UPLOAD_ERR_PARTIAL => 'O envio da imagem foi interrompido. Tente novamente.',
            UPLOAD_ERR_NO_FILE => 'Selecione uma imagem para enviar.',
            default => 'Não foi possível receber a imagem enviada.',
        };
    }
}
