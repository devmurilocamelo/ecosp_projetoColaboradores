<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Respostas JSON padronizadas da API.
 *
 * Todas as rotas devem responder por aqui, para que o formato,
 * os headers e a codificação sejam sempre os mesmos.
 *
 * Sucesso -> o próprio dado (objeto ou lista), ex.: [{"id":1,...}]
 * Erro    -> {"error": "mensagem"} ou {"error": "mensagem", "details": {...}}
 */
final class Response
{
    /**
     * Envia qualquer dado como JSON e encerra a requisição.
     */
    public static function json(mixed $data, int $status = 200): never
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
        }

        echo json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION
        );
        exit;
    }

    /** 200 OK */
    public static function ok(mixed $data): never
    {
        self::json($data, 200);
    }

    /** 201 Created (ex.: agendamento criado) */
    public static function created(mixed $data): never
    {
        self::json($data, 201);
    }

    /**
     * Resposta de erro no formato padrão.
     *
     * @param array<string, mixed> $details campos com problema (usado no 422)
     */
    public static function error(int $status, string $message, array $details = []): never
    {
        $body = ['error' => $message];

        if ($details !== []) {
            $body['details'] = $details;
        }

        self::json($body, $status);
    }

    /** 400 Bad Request */
    public static function badRequest(string $message = 'Requisição inválida.'): never
    {
        self::error(400, $message);
    }

    /** 404 Not Found */
    public static function notFound(string $message = 'Recurso não encontrado.'): never
    {
        self::error(404, $message);
    }

    /**
     * 405 Method Not Allowed, com o header Allow listando os métodos aceitos.
     *
     * @param string[] $allowed
     */
    public static function methodNotAllowed(array $allowed): never
    {
        if (!headers_sent()) {
            header('Allow: ' . implode(', ', $allowed));
        }

        self::error(405, 'Método não permitido.');
    }

    /**
     * 422 Unprocessable Entity (dados que chegaram mas não passam na validação).
     *
     * @param array<string, string> $errors ex.: ['weight_kg' => 'Deve ser maior que zero.']
     */
    public static function unprocessable(array $errors, string $message = 'Dados inválidos.'): never
    {
        self::error(422, $message, $errors);
    }

    /** 500 Internal Server Error (nunca expõe detalhes internos ao cliente) */
    public static function serverError(string $message = 'Erro interno do servidor.'): never
    {
        self::error(500, $message);
    }
}
