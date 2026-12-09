<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use finfo;
use RuntimeException;

final class PhotoUploadService
{
    private const MAX_BYTES = 5 * 1024 * 1024;

    private const MAX_DECODE_PIXELS = 16_000_000;

    private const ALLOWED = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png'  => ['png'],
        'image/webp' => ['webp'],
    ];

    public function __construct(
        private string $uploadDir,
        private string $publicPrefix = 'uploads/'
    ) {
        $this->uploadDir = rtrim($uploadDir, '/\\');
    }

    public function store(array $file): string
    {
        $this->assertUploaded($file);

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);

        if (!isset(self::ALLOWED[$mime])) {
            throw HttpException::unprocessable([
                'photo' => 'Formato inválido. Utilize JPG, PNG ou WEBP.',
            ]);
        }

        $originalName = basename(str_replace('\\', '/', (string) $file['name']));
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!in_array($extension, self::ALLOWED[$mime], true)) {
            throw HttpException::unprocessable([
                'photo' => 'A extensão do arquivo não corresponde ao tipo da imagem.',
            ]);
        }

        if (!$this->isIntactImage($file['tmp_name'], $mime)) {
            throw HttpException::unprocessable([
                'photo' => 'O arquivo enviado está corrompido ou não é uma imagem válida.',
            ]);
        }

        if (!is_dir($this->uploadDir) && !@mkdir($this->uploadDir, 0755, true) && !is_dir($this->uploadDir)) {
            throw new RuntimeException('Não foi possível criar a pasta de uploads: ' . $this->uploadDir);
        }

        if (!is_writable($this->uploadDir)) {
            throw new RuntimeException('Pasta de uploads sem permissão de escrita: ' . $this->uploadDir);
        }

        $fileName = $this->availableName(pathinfo($originalName, PATHINFO_FILENAME), $extension);

        if (!move_uploaded_file($file['tmp_name'], $this->uploadDir . '/' . $fileName)) {
            throw new RuntimeException('Falha ao mover o arquivo enviado.');
        }

        return $this->publicPrefix . $fileName;
    }

    public function delete(?string $photoPath): void
    {
        if ($photoPath === null || !str_starts_with($photoPath, $this->publicPrefix)) {
            return;
        }

        $file = $this->uploadDir . '/' . basename(substr($photoPath, strlen($this->publicPrefix)));

        if (is_file($file)) {
            @unlink($file);
        }
    }

    private function assertUploaded(array $file): void
    {
        if (!isset($file['error'], $file['tmp_name'], $file['name']) || is_array($file['error'])) {
            throw HttpException::unprocessable([
                'photo' => 'Envie um único arquivo de imagem.',
            ]);
        }

        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            throw new HttpException(413, 'A imagem deve possuir até 5 MB.');
        }

        if ($file['error'] === UPLOAD_ERR_NO_FILE) {
            throw HttpException::unprocessable([
                'photo' => 'Selecione uma imagem.',
            ]);
        }

        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new HttpException(400, 'Falha no envio da foto. Tente novamente.');
        }

        if (($file['size'] ?? 0) <= 0) {
            throw HttpException::unprocessable([
                'photo' => 'O arquivo de imagem está vazio.',
            ]);
        }

        if ($file['size'] > self::MAX_BYTES) {
            throw new HttpException(413, 'A imagem deve possuir até 5 MB.');
        }
    }

    private function isIntactImage(string $path, string $mime): bool
    {
        $info = @getimagesize($path);

        if ($info === false || ($info[0] ?? 0) < 1 || ($info[1] ?? 0) < 1 || ($info['mime'] ?? '') !== $mime) {
            return false;
        }

        $data = @file_get_contents($path);

        if ($data === false || !$this->hasCompleteStructure($data, $mime)) {
            return false;
        }

        if (!function_exists('imagecreatefromstring') || $info[0] * $info[1] > self::MAX_DECODE_PIXELS) {
            return true;
        }

        $image = @imagecreatefromstring($data);

        if ($image === false) {
            return false;
        }

        unset($image);

        return true;
    }

    private function hasCompleteStructure(string $data, string $mime): bool
    {
        return match ($mime) {
            'image/png'  => str_contains($data, "IEND\xAE\x42\x60\x82"),
            'image/jpeg' => $this->hasJpegEnd($data),
            'image/webp' => strlen($data) >= 12
                && substr($data, 0, 4) === 'RIFF'
                && substr($data, 8, 4) === 'WEBP'
                && unpack('V', substr($data, 4, 4))[1] + 8 <= strlen($data),
            default      => false,
        };
    }

    private function hasJpegEnd(string $data): bool
    {
        $length = strlen($data);
        $offset = 2;

        while ($offset < $length) {
            if ($data[$offset] !== "\xFF") {
                return false;
            }

            while ($offset < $length && $data[$offset] === "\xFF") {
                $offset++;
            }

            if ($offset >= $length) {
                return false;
            }

            $marker = ord($data[$offset]);
            $offset++;

            if ($marker === 0xD9) {
                return true;
            }

            if ($marker === 0x01 || ($marker >= 0xD0 && $marker <= 0xD7)) {
                continue;
            }

            if ($offset + 2 > $length) {
                return false;
            }

            $segmentLength = unpack('n', substr($data, $offset, 2))[1];

            if ($segmentLength < 2) {
                return false;
            }

            $offset += $segmentLength;

            if ($marker !== 0xDA) {
                continue;
            }

            while (true) {
                $next = strpos($data, "\xFF", $offset);

                if ($next === false || $next + 1 >= $length) {
                    return false;
                }

                $byte = ord($data[$next + 1]);

                if ($byte === 0x00 || ($byte >= 0xD0 && $byte <= 0xD7)) {
                    $offset = $next + 2;
                    continue;
                }

                if ($byte === 0xFF) {
                    $offset = $next + 1;
                    continue;
                }

                $offset = $next;
                break;
            }
        }

        return false;
    }

    private function availableName(string $stem, string $extension): string
    {
        $stem = preg_replace('/[^A-Za-z0-9._-]+/', '_', $stem) ?? '';
        $stem = trim(mb_substr($stem, 0, 100), '._-');

        if ($stem === '') {
            $stem = 'foto';
        }

        $name = $stem . '.' . $extension;
        $counter = 2;

        while (file_exists($this->uploadDir . '/' . $name)) {
            $name = $stem . '-' . $counter . '.' . $extension;
            $counter++;
        }

        return $name;
    }
}
