<?php
declare(strict_types=1);

namespace App\Core;

class View {
    private string $viewsPath;

    public function __construct() {
        $this->viewsPath = dirname(__DIR__, 2) . '/views/';
    }

    public function render(string $view, array $data = [], string $layout = 'main'): string {
        extract($data);
        
        $viewFile = $this->viewsPath . $view . '.php';
        if (!file_exists($viewFile)) {
            throw new \Exception("View file not found: {$viewFile}");
        }

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        if ($layout) {
            $layoutFile = $this->viewsPath . 'layouts/' . $layout . '.php';
            if (file_exists($layoutFile)) {
                ob_start();
                require $layoutFile;
                return ob_get_clean();
            }
        }

        return $content;
    }
}
