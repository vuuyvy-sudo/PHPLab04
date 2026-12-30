<?php
declare(strict_types=1);

/**
 * Lớp cha của mọi controller. abstract: không new Controller() trực tiếp,
 * chỉ dùng qua lớp con (EventController extends Controller ...).
 */
abstract class Controller
{
    /** Giao dữ liệu cho View và in HTML. */
    protected function view(string $view, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        echo View::render($view, $data);
    }

    protected function redirect(string $path): void
    {
        header('Location: ' . url($path), true, 303);
        exit;
    }

    protected function toId(string $raw): ?int
    {
        $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : $id;
    }
}



