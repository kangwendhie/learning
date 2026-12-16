<?php
/**
 * Router sederhana berbasis pola URL.
 */
class Router
{
    private $routes = [];

    public function get($path, $handler)
    {
        $this->add('GET', $path, $handler);
    }

    public function post($path, $handler)
    {
        $this->add('POST', $path, $handler);
    }

    private function add($method, $path, $handler)
    {
        $pattern = preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', rtrim($path, '/') ?: '/');
        $this->routes[] = [$method, '#^' . $pattern . '$#', $handler];
    }

    public function dispatch($method, $path)
    {
        $method = strtoupper($method) === 'HEAD' ? 'GET' : strtoupper($method);
        $methodMismatch = false;

        foreach ($this->routes as $route) {
            list($m, $regex, $handler) = $route;
            if (!preg_match($regex, $path, $matches)) {
                continue;
            }
            if ($m !== $method) {
                $methodMismatch = true;
                continue;
            }
            if ($method === 'POST' && !verify_csrf()) {
                if (!empty($_SERVER['CONTENT_LENGTH']) && empty($_POST) && empty($_FILES)) {
                    flash('error', 'Ukuran data yang dikirim melebihi batas server (post_max_size = ' . ini_get('post_max_size') . ').');
                    back();
                }
                abort(419);
            }
            $params = [];
            foreach ($matches as $k => $v) {
                if (is_string($k)) {
                    $params[] = $v;
                }
            }
            list($class, $action) = $handler;
            $controller = new $class();
            call_user_func_array([$controller, $action], $params);
            return;
        }

        abort($methodMismatch ? 405 : 404);
    }
}
