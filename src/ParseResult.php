<?php

namespace VanOns\FilamentChangelog;

/**
 * The outcome of parsing one file: the entry when it's valid, and the errors and warnings found.
 */
final readonly class ParseResult
{
    /**
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     */
    public function __construct(
        public string $file,
        public ?Entry $entry,
        public array $errors = [],
        public array $warnings = [],
    ) {
    }
}
