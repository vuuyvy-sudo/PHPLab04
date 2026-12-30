<?php
declare(strict_types=1);

final class View
{
    /**
     * Tên tham số có tiền tố __ để KHÔNG trùng với biến mà controller truyền sang
     * (ví dụ controller truyền 'data' => [...] thì trong view vẫn có $data đúng nghĩa).
     */
    public static function render(string $__view, array $__vars = [], ?string $__layout = 'layouts/main'): string
    {
        $__file = BASE_PATH . "/app/views/$__view.php";
        if (!is_file($__file)) {
            throw new RuntimeException("Không tìm thấy view: $__view");
        }
        extract($__vars);                  
        ob_start();
        require $__file;
        $content = ob_get_clean();      

        if ($__layout === null) {
            return $content;
        }
        ob_start();
        require BASE_PATH . "/app/views/$__layout.php";   
        return ob_get_clean();
    }
}



