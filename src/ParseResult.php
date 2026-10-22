<?php

namespace VanOns\FilamentChangelog;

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
