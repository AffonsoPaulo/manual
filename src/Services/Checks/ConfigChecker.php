<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Checks;

use AffonsoPaulo\Manual\Services\Content\FrontMatterParser;
use AffonsoPaulo\Manual\Services\Files\MediaLocator;
use AffonsoPaulo\Manual\Services\ManualPathResolver;
use AffonsoPaulo\Manual\Support\EditorLink;
use AffonsoPaulo\Manual\Support\Favicon;
use AffonsoPaulo\Manual\Support\ManualAssets;
use AffonsoPaulo\Manual\Support\ManualDisplay;
use AffonsoPaulo\Manual\Support\ManualUrl;
use AffonsoPaulo\Manual\Support\Suggestion;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\View\Factory as ViewFactory;

/**
 * Settings of config/manual.php that do nothing with the value they have. The manual opens with the default ones.
 */
final class ConfigChecker {
    public function __construct(
        private readonly ConfigRepository $config,
        private readonly MediaLocator $media,
        private readonly ManualPathResolver $paths,
        private readonly PageFieldChecker $fields,
        private readonly ViewFactory $views,
    ) {
    }

    /**
     * @return list<string>
     */
    public function warnings(): array {
        return [
            ...$this->names(),
            ...$this->values(),
            ...$this->whatPagesNeed(),
            ...$this->tokens(),
            ...$this->social(),
            ...$this->pictures(),
        ];
    }

    /**
     * @return list<string>
     */
    private function names(): array {
        $known = array_keys((array) require dirname(__DIR__, 3) . '/config/manual.php');
        $warnings = [];

        foreach (array_diff(array_keys((array) $this->config->get('manual', [])), $known) as $name) {
            $closest = Suggestion::closest((string) $name, $known);

            // The application may keep settings of its own there.
            if ($closest !== null) {
                $warnings[] = sprintf('"%s" does nothing', $name) . Suggestion::sentence($closest);
            }
        }

        return $warnings;
    }

    /**
     * @return list<string>
     */
    private function values(): array {
        $warnings = [];

        foreach ([...ManualDisplay::OPTIONS, 'theme.mode' => ManualAssets::THEME_MODES] as $name => $accepted) {
            $value = $this->config->get('manual.' . $name);

            if ($value !== null && ! in_array($value, $accepted, strict: true)) {
                $warnings[] = sprintf('%s does not exist in "%s". Use %s.', $this->written($value), $name, implode(', ', $accepted));
            }
        }

        foreach (['page_actions' => FrontMatterParser::PAGE_ACTIONS, 'video_controls' => ManualDisplay::VIDEO_CONTROLS] as $name => $accepted) {
            foreach ((array) $this->config->get('manual.' . $name, []) as $value) {
                if (! in_array($value, $accepted, strict: true)) {
                    $warnings[] = sprintf('%s does not exist in "%s". Use %s.', $this->written($value), $name, implode(', ', $accepted));
                }
            }
        }

        return $warnings;
    }

    /**
     * Without these, no page opens or a part of the manual stops working.
     *
     * @return list<string>
     */
    private function whatPagesNeed(): array {
        $warnings = [];

        foreach ((array) $this->config->get('manual.middleware', []) as $middleware) {
            if (is_string($middleware) && ! $this->fields->middlewareExists(explode(':', $middleware, 2)[0])) {
                $warnings[] = sprintf('there is no middleware named "%s", so no page opens.', $middleware);
            }
        }

        $domain = $this->config->get('manual.domain');

        if (filled($domain) && ManualUrl::domain() === null) {
            $warnings[] = sprintf('%s is not a domain, so the manual opens in every one. Write only the name, such as "help.example.com".', $this->written($domain));
        }

        $view = $this->config->get('manual.view');

        if (is_string($view) && $view !== '' && ! $this->views->exists($view)) {
            $warnings[] = sprintf('there is no view named "%s", so no page opens.', $view);
        }

        $store = $this->config->get('manual.cache_store');

        if (is_string($store) && $store !== '' && $this->config->get('cache.stores.' . $store) === null) {
            $warnings[] = sprintf('there is no cache store named "%s" in config/cache.php, so every page is built again in each visit.', $store);
        }

        $edit = $this->config->get('manual.edit_url');

        if (is_string($edit) && $edit !== '' && ! str_contains($edit, '{path}')) {
            $warnings[] = '"edit_url" has no "{path}", so the button of every page opens the same address.';
        }

        $editor = $this->config->get('manual.editor');

        if (is_string($editor) && $editor !== '' && ! isset(EditorLink::EDITORS[$editor]) && ! str_contains($editor, '{file}')) {
            $warnings[] = sprintf('there is no editor named "%s"', $editor) . (Suggestion::sentence(Suggestion::closest($editor, array_keys(EditorLink::EDITORS))) ?: sprintf('. Use %s, or an address with "{file}" and "{line}".', implode(', ', array_keys(EditorLink::EDITORS))));
        }

        return $warnings;
    }

    /**
     * A style of the application may read tokens of its own, so only what looks like one of ours is a mistake.
     *
     * @return list<string>
     */
    private function tokens(): array {
        preg_match_all('/^ +--([a-z][a-z0-9-]*):/m', (string) file_get_contents(ManualAssets::path('layout.css')), $matches);
        $known = array_values(array_unique($matches[1]));
        $warnings = [];

        foreach (array_keys((array) $this->config->get('manual.theme.tokens', [])) as $name) {
            $closest = in_array($name, $known, strict: true) ? null : Suggestion::closest(ltrim((string) $name, '-'), $known);
            $isRead = preg_match(ManualAssets::TOKEN_PATTERN, (string) $name) === 1;

            // "accent-2" is a token of the application, made from ours.
            if (($closest !== null && ! str_starts_with((string) $name, $closest . '-')) || ! $isRead) {
                $warnings[] = sprintf('"%s" does nothing in "theme.tokens"', $name)
                    . ($isRead ? Suggestion::sentence($closest) : '. Write the name in lower case and without the dashes at the start.');
            }
        }

        return $warnings;
    }

    /**
     * @return list<string>
     */
    private function social(): array {
        $networks = array_keys(ManualDisplay::NETWORKS);
        $warnings = [];

        foreach ((array) $this->config->get('manual.social', []) as $network => $item) {
            if (is_array($item) ? ! isset($item['label'], $item['url']) : filled($item) && ! in_array($network, $networks, strict: true)) {
                $warnings[] = sprintf('"%s" does not appear in "social". Use %s, or a list with "label", "url" and "icon".', $network, implode(', ', $networks));
            }
        }

        return $warnings;
    }

    /**
     * @return list<string>
     */
    private function pictures(): array {
        $favicon = $this->config->get('manual.theme.favicon');
        $written = ['theme.logo' => $this->config->get('manual.theme.logo'), 'theme.favicon' => $favicon];
        $warnings = [];

        foreach (is_array($favicon) ? $favicon : [] as $name => $path) {
            $written['theme.favicon.' . $name] = $path;

            if (! in_array($name, Favicon::names(), strict: true)) {
                $warnings[] = sprintf('"%s" does not exist in "theme.favicon". Use %s.', $name, implode(', ', Favicon::names()));
            }
        }

        foreach ((array) $this->config->get('manual.social', []) as $network => $item) {
            $written['social.' . $network] = is_array($item) ? $item['icon'] ?? null : null;
        }

        foreach ($written as $name => $path) {
            if (is_string($path) && preg_match('~^@images?/+(.+)$~', $path, $matches)) {
                $warnings[] = sprintf('there is no "@image/", used in "%s". Write "@media/%s".', $name, $matches[1]);
            } elseif (is_string($path) && preg_match('~^@media/+(.+)$~', $path, $matches) && ! $this->media->hasExactName($this->paths->mediaFolder() . '/' . $matches[1])) {
                $warnings[] = sprintf('missing image in "%s": %s', $name, $path);
            } elseif (is_string($path) && preg_match('~^(?!@|[a-z][a-z\d+.-]*:|//).+\.(?:svg|png|jpe?g|gif|webp|avif|ico)$~i', $path) === 1 && ! is_file(public_path($path))) {
                $warnings[] = sprintf('missing image in "%s", which must be inside "public": %s', $name, $path);
            }
        }

        return $warnings;
    }

    private function written(mixed $value): string {
        return is_string($value) ? '"' . $value . '"' : (string) json_encode($value, JSON_PARTIAL_OUTPUT_ON_ERROR);
    }
}
