<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Roteador simples da API.
 *
 * Uso:
 *   $router = new Router('/meu_projeto/api');
 *   $router->get('/categories', fn () => ...);
 *   $router->get('/schedules/citizen/{email}', fn (array $params) => ...);
 *   $router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
 *
 * - {nome} na rota vira um parâmetro, entregue ao handler em $params['nome'].
 * - Rota inexistente -> 404 JSON.
 * - Rota existe mas o método não -> 405 JSON com header Allow.
 */
final class Router
{
    /** @var array<int, array{method: string, pattern: string, regex: string, handler: callable}> */
    private array $routes = [];

    /**
     * @param string $basePath parte da URL antes das rotas (ex.: /123_modulo_c/api).
     *                         É removida antes de comparar com as rotas cadastradas.
     */
    public function __construct(private string $basePath = '')
    {
        $this->basePath = rtrim($basePath, '/');
    }

    public function get(string $pattern, callable $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function add(string $method, string $pattern, callable $handler): void
    {
        $pattern = '/' . trim($pattern, '/');

        // /schedules/citizen/{email}  ->  #^/schedules/citizen/(?P<email>[^/]+)$#
        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $pattern);

        $this->routes[] = [
            'method'  => strtoupper($method),
            'pattern' => $pattern,
            'regex'   => '#^' . $regex . '$#',
            'handler' => $handler,
        ];
    }

    /**
     * Encontra a rota da requisição e executa o handler.
     */
    public function dispatch(string $method, string $uri): void
    {
        $method = strtoupper($method);
        $path   = $this->normalizePath($uri);

        $allowedMethods = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }

            if ($route['method'] !== $method) {
                $allowedMethods[] = $route['method'];
                continue;
            }

            // Só os grupos nomeados ({email}, {id}...), já decodificados da URL
            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = rawurldecode($value);
                }
            }

            ($route['handler'])($params);
            return;
        }

        if ($allowedMethods !== []) {
            Response::methodNotAllowed(array_values(array_unique($allowedMethods)));
        }

        Response::notFound('Rota não encontrada.');
    }

    /**
     * Tira a query string, o caminho base e barras extras da URL.
     * Ex.: /123_modulo_c/api/ecopoints/?neighborhood=Mooca  ->  /ecopoints
     */
    private function normalizePath(string $uri): string
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        if ($this->basePath !== '' && str_starts_with($path, $this->basePath)) {
            $path = substr($path, strlen($this->basePath));
        }

        $path = '/' . trim($path, '/');

        return $path;
    }
}
