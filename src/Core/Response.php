<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function json(mixed $data, int $status = 200): never
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
        }

        echo json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_INVALID_UTF8_SUBSTITUTE
        );
        exit;
    }

    public static function ok(mixed $data): never
    {
        self::json($data, 200);
    }

    public static function created(mixed $data): never
    {
        self::json($data, 201);
    }

    public static function error(int $status, string $message, array $details = []): never
    {
        $body = ['error' => $message];

        if ($details !== []) {
            $body['details'] = $details;
        }

        self::json($body, $status);
    }

    public static function badRequest(string $message = 'Requisição inválida.'): never
    {
        self::error(400, $message);
    }

    public static function notFound(string $message = 'Recurso não encontrado.'): never
    {
        self::error(404, $message);
    }

    public static function methodNotAllowed(array $allowed): never
    {
        if (!headers_sent()) {
            header('Allow: ' . implode(', ', $allowed));
        }

        self::error(405, 'Método não permitido.');
    }

    public static function unprocessable(array $errors, string $message = 'Dados inválidos.'): never
    {
        self::error(422, $message, $errors);
    }

    public static function serverError(string $message = 'Erro interno do servidor.'): never
    {
        self::error(500, $message);
    }
}
