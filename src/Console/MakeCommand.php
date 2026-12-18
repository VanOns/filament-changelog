<?php

namespace VanOns\FilamentChangelog\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use VanOns\FilamentChangelog\Changelog;
use VanOns\FilamentChangelog\Console\Concerns\ResolvesEntriesFolder;
use VanOns\FilamentChangelog\EntryParser;
use VanOns\FilamentChangelog\Terms;

/**
 * Creates an entry file from a template, listing the project's types, categories and scopes.
 */
class MakeCommand extends Command
{
    use ResolvesEntriesFolder;

    protected $signature = 'changelog:make
        {name : Title or slug of the entry, e.g. "Schedule pages"}
        {--u|unreleased : Leave the date to `changelog:release`}
        {--path= : Folder with the entries, defaults to the configured path}';

    protected $description = 'Create a changelog entry from a template';

    public function handle(Changelog $changelog): int
    {
        $name = trim($this->argument('name'));
        $slug = Str::slug($name);

        if ($slug === '') {
            $this->components->error('The name needs at least one letter or digit.');

            return self::FAILURE;
        }

        $directory = $this->entriesFolder($changelog);
        $unreleased = (bool) $this->option('unreleased');
        $date = now()->format('Y-m-d H:i');
        $file = ($unreleased ? '' : substr($date, 0, 10) . '-') . $slug . '.md';
        $path = $directory . '/' . $file;

        if (file_exists($path)) {
            $this->components->error("{$file} already exists.");

            return self::FAILURE;
        }

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $title = str_contains($name, ' ') ? $name : Str::ucfirst(str_replace('-', ' ', $slug));

        file_put_contents($path, $this->template($title, $unreleased ? EntryParser::UNRELEASED : $date));

        $this->components->info('Created ' . Str::after($path, base_path() . '/') . '.');
        $this->line('  Replace the placeholder text, then check the entry with <comment>php artisan changelog:validate</comment>.');

        return self::SUCCESS;
    }

    protected function template(string $title, string $date): string
    {
        $title = addcslashes($title, '"\\');
        $placeholder = EntryParser::PLACEHOLDER;
        $types = array_keys(Terms::types());
        $type = ($types[0] ?? 'new') . ' #' . implode(', ', $types);
        $categories = array_keys(Terms::categories());
        $category = $categories === [] ? '' : "\n#category: {$categories[0]} #" . implode(', ', $categories) . ', or a list: [' . implode(', ', $categories) . ']';
        $scopes = Terms::scopes();
        $scope = $scopes === [] ? '' : "\n#scope: {$scopes[0]} #" . implode(', ', $scopes) . ', or a list; leave out to show it everywhere';

        return <<<MD
            ---
            title: "{$title}"
            date: {$date}
            type: {$type}
            #Optional:{$category}{$scope}
            #version: v1.0.0
            #highlight: true
            #image: images/name.webp #or a list: [images/one.webp, images/two.webp]
            #link: App\Filament\Resources\PageResource #only when the entry is about one screen; or a /path or URL
            #refs: [TICKET-123, "#123"]
            ---
            {$placeholder}.

            MD;
    }
}
