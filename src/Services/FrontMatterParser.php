<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use ServeraCloud\Manual\Data\ParsedFrontMatter;
use ServeraCloud\Manual\Exceptions\InvalidFrontMatterException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

final class FrontMatterParser {
    private const array TEXT_FIELDS = ['title', 'slug', 'url', 'description', 'key'];

    public function parse(string $contents, string $documentPath): ParsedFrontMatter {
        // BSR_ANYCRLF: otherwise \R also matches a byte that is part of some letters, such as "Å".
        if (! preg_match('/(*BSR_ANYCRLF)\A(?:[ \t]*\R)*---[ \t]*\R(?:(.*?)\R)??---[ \t]*(?:\R|\z)/s', $contents, $matches)) {
            return new ParsedFrontMatter([], $contents);
        }

        try {
            $attributes = Yaml::parse($matches[1] ?? '');
        } catch (ParseException $exception) {
            if ($exception->getParsedLine() > 0) {
                $linesBefore = substr_count((string) strstr($contents, '---', before_needle: true), "\n") + 1;
                $exception->setParsedLine($exception->getParsedLine() + $linesBefore);
            }

            throw new InvalidFrontMatterException(sprintf(
                'Invalid YAML front matter in "%s": %s',
                $documentPath,
                $exception->getMessage(),
            ), previous: $exception);
        }

        if ($attributes === null) {
            $attributes = [];
        }

        if (! is_array($attributes)) {
            throw new InvalidFrontMatterException(sprintf(
                'The front matter for "%s" must be a YAML object.',
                $documentPath,
            ));
        }

        // A field left blank is the same as a missing one.
        $attributes = array_filter($attributes, fn(mixed $value): bool => $value !== null);
        $normalized = $this->normalizeAttributes($this->restoreNumericText($attributes, $matches[1] ?? ''), $documentPath);

        return new ParsedFrontMatter(
            attributes: $normalized,
            body: substr($contents, strlen($matches[0])),
        );
    }

    /**
     * YAML reads unquoted values such as "2024", "1.10" or "2024-01-01" as numbers. Text
     * fields keep them exactly as written.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function restoreNumericText(array $attributes, string $yaml): array {
        foreach (self::TEXT_FIELDS as $key) {
            $value = $attributes[$key] ?? null;

            if (! is_int($value) && ! is_float($value)) {
                continue;
            }

            $attributes[$key] = preg_match('/^' . $key . '[ \t]*:[ \t]+(.+?)[ \t]*(?:[ \t]#.*)?\r?$/m', $yaml, $matches)
                ? $matches[1]
                : (string) $value;
        }

        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function normalizeAttributes(array $attributes, string $documentPath): array {
        foreach (self::TEXT_FIELDS as $key) {
            if (array_key_exists($key, $attributes) && ! is_string($attributes[$key])) {
                throw new InvalidFrontMatterException(sprintf(
                    'The "%s" front matter for "%s" must be a string.',
                    $key,
                    $documentPath,
                ));
            }
        }

        if (array_key_exists('hidden', $attributes) && ! is_bool($attributes['hidden'])) {
            throw new InvalidFrontMatterException(sprintf(
                'The "hidden" front matter for "%s" must be a boolean.',
                $documentPath,
            ));
        }

        if (array_key_exists('order', $attributes)) {
            $order = $attributes['order'];

            if (! is_int($order) && ! (is_string($order) && preg_match('/^-?\d+$/', $order))) {
                throw new InvalidFrontMatterException(sprintf(
                    'The "order" front matter for "%s" must be an integer.',
                    $documentPath,
                ));
            }

            $attributes['order'] = (int) $order;
        }

        if (array_key_exists('key', $attributes)) {
            $docKey = trim((string) $attributes['key']);

            if ($docKey === '') {
                throw new InvalidFrontMatterException(sprintf(
                    'The "key" front matter for "%s" cannot be empty.',
                    $documentPath,
                ));
            }

            $attributes['key'] = $docKey;
        }

        return $attributes;
    }
}
