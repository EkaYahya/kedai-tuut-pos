<?php

namespace app\Core;

class App {
    public function __construct() {
        $segments = $this->parseUrl();
        $controllerClass = '\\app\\Controllers\\HomeController';
        $consumedSegments = 0;

        if (!empty($segments)) {
            if (in_array($segments[0], ['admin', 'api'], true) && isset($segments[1])) {
                $namespace = ucfirst($segments[0]);
                $controller = ucfirst($segments[1]) . 'Controller';
                $candidateFile = APP_PATH . '/Controllers/' . $namespace . '/' . $controller . '.php';
                if (!is_file($candidateFile)) {
                    $this->notFound();
                }
                $controllerClass = "\\app\\Controllers\\{$namespace}\\{$controller}";
                $consumedSegments = 2;
            } else {
                $controller = ucfirst($segments[0]) . 'Controller';
                $candidateFile = APP_PATH . '/Controllers/' . $controller . '.php';
                if (!is_file($candidateFile)) {
                    $this->notFound();
                }
                $controllerClass = "\\app\\Controllers\\{$controller}";
                $consumedSegments = 1;
            }
        }

        if (!class_exists($controllerClass)) {
            $this->notFound();
        }
        $controllerObject = new $controllerClass();

        $method = 'index';
        if (isset($segments[$consumedSegments])) {
            $method = $segments[$consumedSegments];
            $consumedSegments++;
        }

        if (str_starts_with($method, '__') || !method_exists($controllerObject, $method)) {
            $this->notFound();
        }

        $reflection = new \ReflectionMethod($controllerObject, $method);
        if (!$reflection->isPublic() || $reflection->getDeclaringClass()->getName() !== ltrim($controllerClass, '\\')) {
            $this->notFound();
        }

        $params = array_slice($segments, $consumedSegments);
        call_user_func_array([$controllerObject, $method], $params);
    }

    public function parseUrl(): array {
        if (!isset($_GET['url']) || $_GET['url'] === '') {
            return [];
        }

        $path = filter_var(rtrim((string)$_GET['url'], '/'), FILTER_SANITIZE_URL);
        return array_values(array_filter(explode('/', $path), static fn($part) => $part !== ''));
    }

    private function notFound(): void {
        http_response_code(404);
        exit('404 Not Found');
    }
}
