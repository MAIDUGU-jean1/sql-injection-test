<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Pure-PHP template renderer supporting layouts and reusable components.
 */
final class View
{
    private static string $viewsPath = '';
    /** @var array<string, mixed> */
    private static array $shared = [];

    public static function configure(string $viewsPath): void
    {
        self::$viewsPath = rtrim($viewsPath, '/\\');
    }

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function render(string $template, array $data = [], ?string $layout = 'public'): string
    {
        $content = self::renderPartial($template, $data);
        if ($layout === null || $layout === '') {
            return $content;
        }

        $layoutData = array_merge($data, ['content' => $content]);
        return self::renderPartial('layouts/' . $layout, $layoutData);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function renderPartial(string $template, array $data = []): string
    {
        if (self::$viewsPath === '') {
            throw new RuntimeException('View path has not been configured.');
        }

        $relative = str_replace(['..', '\\'], ['', '/'], ltrim($template, '/'));
        $file = self::$viewsPath . '/' . $relative . '.php';
        if (!is_file($file)) {
            throw new RuntimeException(sprintf('View template not found: %s', $relative));
        }

        $vars = array_merge(self::$shared, $data);
        $renderPartial = static fn(string $partial, array $partialData = []): string =>
            self::renderPartial($partial, array_merge($vars, $partialData));

        ob_start();
        try {
            extract($vars, EXTR_SKIP);
            include $file;
            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}

