<?php

class View {
    public static function render($view, $data = []) {
        extract($data);

        ob_start();

        $viewPath = __DIR__ . "/../views/{$view}.php";
        
        if (file_exists($viewPath)) {
            require $viewPath;
        } else {
            echo "Error: View '{$view}' not found.";
        }

        $content = ob_get_clean();
        
        return $content;
    }
}
?>