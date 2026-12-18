<?php

namespace VanOns\FilamentChangelog\Console;

use Illuminate\Console\Command;
use VanOns\FilamentChangelog\Changelog;
use VanOns\FilamentChangelog\Console\Concerns\ResolvesEntriesFolder;

/**
 * Checks every entry file and reports its errors and warnings; fails when an entry is invalid.
 */
class ValidateCommand extends Command
{
    use ResolvesEntriesFolder;

    protected $signature = 'changelog:validate
        {--path= : Folder with the entries, defaults to the configured path}
        {--strict : Fail when the entries folder does not exist}';

    protected $description = 'Check the changelog entries against the entry format';

    public function handle(Changelog $changelog): int
    {
        $directory = $this->entriesFolder($changelog);

        if ($this->failsOnMissingFolder($directory, (bool) $this->option('strict'))) {
            return self::FAILURE;
        }

        $results = $changelog->parseAll($directory);
        $invalid = 0;
        $warnings = 0;

        foreach ($results as $result) {
            if ($result->errors === [] && $result->warnings === []) {
                continue;
            }

            $this->newLine();
            $this->line($result->errors === [] ? "<fg=yellow>{$result->file}</>" : "<fg=red>{$result->file}</>");

            foreach ($result->errors as $error) {
                $this->line("  <fg=red>✗</> {$error}");
            }

            foreach ($result->warnings as $warning) {
                $this->line("  <fg=yellow>!</> {$warning}");
            }

            $invalid += $result->errors === [] ? 0 : 1;
            $warnings += count($result->warnings);
        }

        $this->newLine();

        $summary = sprintf('%d entries checked, %d invalid, %d warnings.', count($results), $invalid, $warnings);

        if ($invalid > 0) {
            $this->components->error($summary . ' Invalid entries are left out of the changelog.');

            return self::FAILURE;
        }

        $this->components->info($summary);

        return self::SUCCESS;
    }
}
