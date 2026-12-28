<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Checks;

use AffonsoPaulo\Manual\Data\DocumentDescriptor;
use AffonsoPaulo\Manual\Data\ManualManifest;
use AffonsoPaulo\Manual\Services\Content\FrontMatterParser;
use AffonsoPaulo\Manual\Support\FileLabel;
use AffonsoPaulo\Manual\Support\ManualIcon;
use AffonsoPaulo\Manual\Support\NumberedName;
use AffonsoPaulo\Manual\Support\SectionColor;
use AffonsoPaulo\Manual\Support\Suggestion;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Routing\Router;
use Illuminate\Support\Str;

/**
 * Fields that never break a page, but do nothing with the value they have.
 */
final class PageFieldChecker {
    /** Too far from the name in English to look like a typing mistake, and a draft would be open to everyone. */
    private const array TRANSLATED = ['rascunho' => 'draft', 'oculto' => 'hidden', 'descricao' => 'description', 'descrição' => 'description'];

    /** Names that other tools use. */
    private const array FOREIGN = [
        'weight' => 'order', 'sidebar_position' => 'order', 'nav_order' => 'order', 'date' => 'published', 'lastmod' => 'updated', 'last_modified_at' => 'updated',
        'aliases' => 'redirect_from', 'permalink' => 'url', 'unlisted' => 'hidden',
    ];

    public function __construct(private readonly Container $container, private readonly ConfigRepository $config) {
    }

    /**
     * The folder "guides" beside "guides.md", when both have the same name in the menu.
     */
    private function folderWithoutPage(DocumentDescriptor $document, ManualManifest $manifest): ?string {
        $name = NumberedName::without($document->basename);
        // Without Latin letters, there is no slug.
        $plain = fn(string $text): string => Str::slug($text) ?: mb_strtolower(trim($text));

        if ($document->isIndex || $document->hidden || $plain($document->title) !== $plain(FileLabel::of($name))) {
            return null;
        }

        // The position numbers of the two may be different.
        foreach (glob(addcslashes(dirname($document->absolutePath), '[]{}*?') . '/*' . addcslashes($name, '[]{}*?'), GLOB_ONLYDIR) ?: [] as $folder) {
            if (NumberedName::without(basename($folder)) === $name && ! is_file($folder . '/index.md')
                && ($manifest->navigationRoot->descendant([...$document->directorySegments, basename($folder)])?->entries() ?? []) !== []) {
                return basename($folder);
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function warnings(DocumentDescriptor $document, ManualManifest $manifest): array {
        $fields = $document->frontMatter;
        $warnings = [];

        if (isset($fields['icon']) && ! ManualIcon::exists($fields['icon'])) {
            $warnings[] = sprintf('there is no icon named "%s"', $fields['icon']) . (Suggestion::sentence(Suggestion::closest($fields['icon'], ManualIcon::names())) ?: '. The names are in https://lucide.dev/icons.');
        }

        if (isset($fields['color'])) {
            $color = $fields['color'];

            if (! $document->isIndex || $document->directorySegments === []) {
                $warnings[] = '"color" only works in the index.md of a folder.';
            } elseif (SectionColor::resolve($color) === null) {
                $warnings[] = is_string($color) && str_starts_with($color, ' ')
                    ? sprintf('put quotes around each color in "color:%s". Without them, YAML reads the # as a comment.', $color)
                    : sprintf('the color %s is not valid, so the section uses the main one.', json_encode($color, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR));
            }
        }

        if (isset($fields['layout']) && ! ($document->isIndex && $document->directorySegments === [])) {
            $warnings[] = '"layout: home" only works in the index.md at the root of the manual.';
        }

        if (isset($fields['url'], $fields['slug'])) {
            $warnings[] = '"slug" does nothing together with "url", which already is the whole address.';
        }

        // Only the settings at the start of the file are taken out of the text.
        if (preg_match('/\A\s*---[ \t]*\n\s*(?:' . implode('|', FrontMatterParser::FIELDS) . ')[ \t]*:/', $document->markdown) === 1) {
            $warnings[] = 'the settings at the start of the page appear as text. Close them with a line that has only "---".';
        }

        foreach ($fields['middleware'] ?? [] as $middleware) {
            if (! $this->middlewareExists(explode(':', $middleware, 2)[0])) {
                $warnings[] = sprintf('there is no middleware named "%s", so nobody can open the page.', $middleware);
            }
        }

        // A view of the application may read these.
        $foreign = ($this->config->get('manual.view') ?: 'manual::page') === 'manual::page' ? self::FOREIGN : [];

        if ($foreign !== [] && isset($fields['publish'])) {
            $warnings[] = '"publish" does nothing. ' . (in_array($fields['publish'], [false, 'no', 'off'], strict: true) ? 'To keep the page from the readers, use "draft: true".' : 'Every page is published, unless it has "draft: true".');
        }

        if ($foreign !== [] && isset($fields['files'])) {
            $warnings[] = '"files" only works in the index.md of a folder inside the ones of the images and of the files to download.';
        }

        // Close to "published", which is a date.
        unset($fields['publish'], $fields['files']);

        foreach (array_keys($fields) as $name) {
            // A custom view may use other names. One almost equal to a known one is a mistake, and an error in "middleware".
            if (! in_array($name, FrontMatterParser::FIELDS, strict: true) && ($closest = self::TRANSLATED[mb_strtolower((string) $name)] ?? $foreign[$name] ?? Suggestion::closest((string) $name, array_diff(FrontMatterParser::FIELDS, ['middleware']))) !== null) {
                $warnings[] = sprintf('"%s" does nothing', $name) . Suggestion::sentence($closest);
            }
        }

        // As GitHub shows it, but only when the folder has no page of its own.
        if (strtolower($document->basename) === 'readme' && ! is_file(dirname($document->absolutePath) . '/index.md') && $manifest->documentForRoute(trim(dirname('/' . $document->routePath), '/\\')) === null) {
            $warnings[] = 'to make this the page of its folder, rename it to "index.md".';
        }

        $folder = $this->folderWithoutPage($document, $manifest);

        if ($folder !== null) {
            $warnings[] = sprintf('the menu shows this page and the folder "%1$s" with the same name. To have only one, move the page to "%1$s/index.md". The address stays the same.', $folder);
        }

        // Without the ones that only a translation has, which are checked there.
        foreach ($fields['redirect_from'] ?? [] as $address) {
            $owner = $manifest->documentForRoute($address) ?? $manifest->others?->documentForRoute($address) ?? $manifest->documentMovedFrom($address);

            // A translation may have the same name and another address.
            if ($owner !== null && ($owner->relativePath !== $document->relativePath || $owner->routePath !== $document->routePath)) {
                $warnings[] = sprintf('"redirect_from: %s" does nothing, because that address leads to "%s".', $address, $this->fileOf($owner, $document));
            } elseif ($owner?->routePath === $address) {
                $warnings[] = sprintf('"redirect_from: %s" is the current address of the page. Write the one it had before.', $address);
            }
        }

        return $warnings;
    }

    /**
     * With the folder of the language, when it is not the one of the page.
     */
    private function fileOf(DocumentDescriptor $owner, DocumentDescriptor $document): string {
        $folder = fn(DocumentDescriptor $page): string => basename(substr($page->absolutePath, 0, -strlen($page->relativePath)));

        return $folder($owner) === $folder($document) ? $owner->relativePath : $folder($owner) . '/' . $owner->relativePath;
    }

    public function middlewareExists(string $name): bool {
        // The names registered in bootstrap/app.php only reach the router together with the HTTP kernel.
        if ($this->container->bound(HttpKernel::class)) {
            $this->container->make(HttpKernel::class);
        }

        $router = $this->container->make(Router::class);

        return isset($router->getMiddleware()[$name]) || $router->hasMiddlewareGroup($name) || (class_exists($name) && method_exists($name, 'handle'));
    }
}
