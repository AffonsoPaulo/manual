<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use ServeraCloud\Manual\Support\ManualAssets;
use ServeraCloud\Manual\Support\ManualDisplay;
use ServeraCloud\Manual\Support\Suggestion;

/**
 * Settings of config/manual.php that do nothing with the value they have. The manual opens with the default ones.
 */
final class ConfigChecker {
    public function __construct(
        private readonly ConfigRepository $config,
        private readonly ImageLocator $images,
        private readonly ManualPathResolver $paths,
    ) {
    }

    /**
     * @return list<string>
     */
    public function warnings(): array {
        return [
            ...$this->names(),
            ...$this->values(),
            ...$this->tokens(),
            ...$this->social(),
            ...$this->pictures(),
        ];
    }

    /**
     * @return list<string>
     */
    private function names(): array {
        $known = array_keys((array) require dirname(__DIR__, 2) . '/config/manual.php');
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

        foreach ((array) $this->config->get('manual.page_actions', []) as $action) {
            if (! in_array($action, FrontMatterParser::PAGE_ACTIONS, strict: true)) {
                $warnings[] = sprintf('%s does not exist in "page_actions". Use %s.', $this->written($action), implode(', ', FrontMatterParser::PAGE_ACTIONS));
            }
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
        $written = ['theme.logo' => $this->config->get('manual.theme.logo')];

        foreach ((array) $this->config->get('manual.social', []) as $network => $item) {
            $written['social.' . $network] = is_array($item) ? $item['icon'] ?? null : null;
        }

        $warnings = [];

        foreach ($written as $name => $path) {
            if (is_string($path) && preg_match('~^@images?/+(.+)$~', $path, $matches) && ! $this->images->hasExactName($this->paths->imagesFolder() . '/' . $matches[1])) {
                $warnings[] = sprintf('missing image in "%s": %s', $name, $path);
            }
        }

        return $warnings;
    }

    private function written(mixed $value): string {
        return is_string($value) ? '"' . $value . '"' : (string) json_encode($value, JSON_PARTIAL_OUTPUT_ON_ERROR);
    }
}
