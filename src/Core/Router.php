<?php

namespace App\Core;

class Router
{
    private array $routes = [];

    public function get(string $path, string $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    public function post(string $path, string $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    private function addRoute(string $method, string $path, string $handler): void
    {
        $this->routes[] = compact('method', 'path', 'handler');
    }

    public function dispatch(): void
    {
        $requestMethod = $_SERVER['REQUEST_METHOD'];
        $requestUri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $requestUri    = '/' . trim($requestUri, '/');

        // Support _method override for PUT/DELETE via POST forms
        if ($requestMethod === 'POST' && isset($_POST['_method'])) {
            $requestMethod = strtoupper($_POST['_method']);
        }

        foreach ($this->routes as $route) {
            $params = $this->match($route['path'], $requestUri);
            if ($params !== null && $route['method'] === $requestMethod) {
                $this->call($route['handler'], $params);
                return;
            }
        }

        // 404
        http_response_code(404);
        $this->call('ErrorController@notFound', []);
    }

    private function match(string $routePath, string $requestUri): ?array
    {
        $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $routePath);
        $pattern = '@^' . $pattern . '$@';

        if (preg_match($pattern, $requestUri, $matches)) {
            return array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
        }
        return null;
    }

    private function call(string $handler, array $params): void
    {
        [$class, $method] = explode('@', $handler);
        $fqcn = "App\\Controllers\\{$class}";

        if (!class_exists($fqcn)) {
            http_response_code(500);
            echo "Controller {$fqcn} not found.";
            return;
        }

        $controller = new $fqcn();
        $controller->$method($params);
    }
}
