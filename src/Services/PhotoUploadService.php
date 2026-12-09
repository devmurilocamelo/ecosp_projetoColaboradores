<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use finfo;
use RuntimeException;

final class PhotoUploadService
{
    private const MAX_BYTES = 5 * 1024 * 1024;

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

        // 1. Verifica o MIME type real do conteúdo do arquivo
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);

        if (!isset(self::ALLOWED[$mime])) {
            throw HttpException::unprocessable([
                'photo' => 'Formato inválido. Utilize JPG, PNG ou WEBP.',
            ]);
        }

        // 2. Verifica se a extensão enviada condiz com o MIME type real
        $originalName = basename(str_replace('\\', '/', (string) $file['name']));
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!in_array($extension, self::ALLOWED[$mime], true)) {
            throw HttpException::unprocessable([
                'photo' => 'A extensão do arquivo não corresponde ao tipo da imagem.',
            ]);
        }

        // 3. Garante que o arquivo é uma imagem íntegra e possui dimensões válidas
        $imageInfo = @getimagesize($file['tmp_name']);
        if ($imageInfo === false || ($imageInfo[0] ?? 0) < 1 || ($imageInfo[1] ?? 0) < 1) {
            throw HttpException::unprocessable([
                'photo' => 'O arquivo enviado está corrompido ou não é uma imagem válida.',
            ]);
        }

        // 4. Cria a pasta de destino caso não exista no servidor (ex: Render)
        if (!is_dir($this->uploadDir) && !@mkdir($this->uploadDir, 0755, true) && !is_dir($this->uploadDir)) {
            throw new RuntimeException('Não foi possível criar a pasta de uploads: ' . $this->uploadDir);
        }

        if (!is_writable($this->uploadDir)) {
            throw new RuntimeException('Pasta de uploads sem permissão de escrita: ' . $this->uploadDir);
        }

        // 5. Gera nome seguro e move o arquivo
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
            throw HttpException::unprocessable([
                'photo' => 'A imagem deve possuir até 5 MB.',
            ]);
        }

        if ($file['error'] === UPLOAD_ERR_NO_FILE) {
            throw HttpException::unprocessable([
                'photo' => 'Selecione uma imagem.',
            ]);
        }

        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw HttpException::unprocessable([
                'photo' => 'Falha no envio da foto. Tente novamente.',
            ]);
        }

        if (($file['size'] ?? 0) <= 0) {
            throw HttpException::unprocessable([
                'photo' => 'O arquivo de imagem está vazio.',
            ]);
        }

        if ($file['size'] > self::MAX_BYTES) {
            throw HttpException::unprocessable([
                'photo' => 'A imagem deve possuir até 5 MB.',
            ]);
        }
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

?>