<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Support;

use Illuminate\Support\Str;
use ServeraCloud\Manual\Data\DocumentDescriptor;
use ServeraCloud\Manual\Services\ManualPathResolver;

/**
 * Where a file of the manual is opened to be corrected: the editor of the computer while the application runs in it,
 * and "edit_url" anywhere else.
 */
final class EditorLink {
    /** The same names Laravel accepts in "app.editor". */
    public const array EDITORS = [
        'vscode' => 'vscode://file/{file}:{line}',
        'vscode-insiders' => 'vscode-insiders://file/{file}:{line}',
        'vscodium' => 'vscodium://file/{file}:{line}',
        'cursor' => 'cursor://file/{file}:{line}',
        'windsurf' => 'windsurf://file/{file}:{line}',
        'antigravity' => 'antigravity://file/{file}:{line}',
        'kiro' => 'kiro://file/{file}:{line}',
        'trae' => 'trae://file/{file}:{line}',
        'zed' => 'zed://file/{file}:{line}',
        'phpstorm' => 'phpstorm://open?file={file}&line={line}',
        'idea' => 'idea://open?file={file}&line={line}',
        'sublime' => 'subl://open?url=file://{file}&line={line}',
        'textmate' => 'txmt://open?url=file://{file}&line={line}',
        'nova' => 'nova://core/open/file?filename={file}&line={line}',
    ];

    /**
     * @param  string  $file  Path in the folder of the language, or in the one of the manual, as in "_includes/notice.md".
     * @param  DocumentDescriptor|null  $document  The page that is open, which may be of another language.
     */
    public static function to(string $file, int $line = 0, ?DocumentDescriptor $document = null): ?string {
        $paths = app(ManualPathResolver::class);
        $root = self::slashes($paths->rootPath());
        $folder = self::slashes($document === null ? $paths->sourcePath() : substr($document->absolutePath, 0, -strlen($document->relativePath)));

        foreach ([$folder, $root] as $parent) {
            $path = rtrim($parent, '/') . '/' . $file;

            if (is_file($path)) {
                return app()->isLocal() ? self::inEditor($path, $line) : self::online(Str::after($path, $root . '/'), $line);
            }
        }

        return null;
    }

    private static function inEditor(string $path, int $line): ?string {
        $editor = config('manual.editor') ?? config('app.editor') ?? 'vscode';

        // With Docker, the folder of the application is another one in the computer.
        if (is_array($editor)) {
            $path = isset($editor['base_path']) ? Str::replaceStart(self::slashes(base_path()), self::slashes((string) $editor['base_path']), $path) : $path;
            $editor = $editor['href'] ?? $editor['name'] ?? 'vscode';
        }

        $address = is_string($editor) ? self::EDITORS[$editor] ?? $editor : '';

        return str_contains($address, '{file}')
            ? str_replace(['{file}', '{line}'], [str_replace('%3A', ':', self::encode($path)), (string) max(1, $line)], $address)
            : null;
    }

    private static function online(string $path, int $line): ?string {
        $pattern = (string) config('manual.edit_url', '');

        if ($pattern === '') {
            return null;
        }

        $url = str_replace('{path}', self::encode($path), $pattern);

        // The editor of GitHub and GitLab ignores the line, and the page with the source of the file goes to it.
        return $line > 0 && preg_match('~^https://(?:github|gitlab)\.com/[^?#]+$~', $url) === 1
            ? preg_replace('~/edit/~', '/blob/', $url, 1) . '?plain=1#L' . $line
            : $url;
    }

    private static function encode(string $path): string {
        return implode('/', array_map(rawurlencode(...), explode('/', $path)));
    }

    private static function slashes(string $path): string {
        return str_replace('\\', '/', $path);
    }
}
