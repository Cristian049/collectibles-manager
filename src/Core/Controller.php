<?php

namespace App\Core;

class Controller
{
    protected function render(string $view, array $data = [], ?string $layout = 'main'): void
    {
        $data['session']       = Session::user();
        $data['flashSuccess']  = Session::getFlash('success');
        $data['flashError']    = Session::getFlash('error');

        // Extract data for view
        extract($data);

        $viewFile = ROOT_PATH . "/views/{$view}.php";
        if (!file_exists($viewFile)) {
            http_response_code(500);
            echo "View not found: {$view}";
            return;
        }

        if ($layout) {
            $content = $this->capture($viewFile, $data);
            $layoutFile = ROOT_PATH . "/views/layouts/{$layout}.php";
            extract(['content' => $content, ...$data]);
            require $layoutFile;
        } else {
            require $viewFile;
        }
    }

    protected function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    protected function redirect(string $url, int $status = 302): void
    {
        http_response_code($status);
        header("Location: {$url}");
        exit;
    }

    protected function requireAuth(): void
    {
        if (!Session::isLoggedIn()) {
            Session::set('returnTo', $_SERVER['REQUEST_URI']);
            Session::flash('error', 'You must be logged in to do that.');
            $this->redirect('/auth/login');
        }
    }

    protected function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    protected function file(string $key): ?array
    {
        return isset($_FILES[$key]) && $_FILES[$key]['error'] === UPLOAD_ERR_OK
            ? $_FILES[$key]
            : null;
    }

    protected function files(string $key): array
    {
        if (!isset($_FILES[$key])) return [];
        $files = [];
        foreach ($_FILES[$key]['name'] as $i => $name) {
            if ($_FILES[$key]['error'][$i] === UPLOAD_ERR_OK) {
                $files[] = [
                    'name'     => $name,
                    'tmp_name' => $_FILES[$key]['tmp_name'][$i],
                    'size'     => $_FILES[$key]['size'][$i],
                    'type'     => $_FILES[$key]['type'][$i],
                ];
            }
        }
        return $files;
    }

    private function capture(string $file, array $data): string
    {
        extract($data);
        ob_start();
        require $file;
        return ob_get_clean();
    }
}
