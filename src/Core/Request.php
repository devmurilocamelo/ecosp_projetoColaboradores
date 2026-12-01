<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    public static function body(): array
    {
        $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');

        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');

            if ($raw === false || trim($raw) === '') {
                return [];
            }

            $data = json_decode($raw, true);

            if (!is_array($data) || array_is_list($data) && $data !== []) {
                Response::badRequest('O corpo da requisição deve ser um objeto JSON válido.');
            }

            return $data;
        }

        return $_POST;
    }

    public static function query(string $key): ?string
    {
        $value = $_GET[$key] ?? null;

        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    public static function exceedsPostLimit(): bool
    {
        $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);

        return $length > 0 && $_POST === [] && $_FILES === [];
    }
}
