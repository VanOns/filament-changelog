<?php

/**
 * The text of a Markdown file from one heading up to the next given heading.
 */
function docsSection(string $path, string $from, string $to): string
{
    $contents = (string) file_get_contents($path);
    $start = strpos($contents, $from);
    $end = strpos($contents, $to);

    if ($start === false || $end === false) {
        throw new RuntimeException(basename($path) . " has no '{$from}' or '{$to}' heading.");
    }

    return substr($contents, $start, $end - $start);
}

/**
 * Lines of Markdown files that paste a value someone else controls into a workflow script, instead of passing it
 * as a step input or through `env`. Commit SHAs are safe.
 *
 * @param  list<string>  $files
 * @return list<string>
 */
function docsUnsafeWorkflowLines(array $files): array
{
    $unsafe = [];

    foreach ($files as $file) {
        foreach (file($file) ?: [] as $number => $line) {
            if (preg_match('/^\s+(?!run:|script:)[\w-]+:\s*\$\{\{[^}]*\}\}\s*$/', $line)) {
                continue;
            }

            preg_match_all('/\$\{\{(.*?)\}\}/', $line, $expressions);

            foreach ($expressions[1] as $expression) {
                if (preg_match('/\b(github\.(event\.|ref_name\b|head_ref\b|base_ref\b)|inputs\.|(steps|needs)\.[\w-]+\.outputs\.)/', $expression)
                    && !preg_match('/\.sha\s*$/', $expression)) {
                    $unsafe[] = basename($file) . ':' . ($number + 1);
                }
            }
        }
    }

    return $unsafe;
}

/**
 * @return list<string>
 */
function docsSkillFiles(): array
{
    return glob(dirname(__DIR__, 2) . '/resources/boost/skills/changelog/{,references/}*.md', GLOB_BRACE) ?: [];
}

it('keeps the entry format of the Boost skill in sync with the docs', function () {
    $root = dirname(__DIR__, 2);
    $docs = docsSection("{$root}/docs/usage/entries.md", '## Location', '## Grouping');
    $skill = docsSection("{$root}/resources/boost/skills/changelog/references/format.md", '## Location', '## Grouping');

    expect($docs)->toContain('## File')
        ->and($skill)->toBe($docs);
});

it('describes the package as it is in the Boost skill', function () {
    expect(docsSkillFiles())->not->toBeEmpty();

    foreach (docsSkillFiles() as $file) {
        expect(file_get_contents($file))->not->toMatch('/future (Filament )?(changelog )?package/i');
    }
});

it('passes GitHub event values to workflow scripts through env', function () {
    $root = dirname(__DIR__, 2);

    expect(docsUnsafeWorkflowLines([...glob("{$root}/docs/*.md") ?: [], ...glob("{$root}/docs/usage/*.md") ?: [], ...docsSkillFiles(), "{$root}/README.md"]))->toBe([]);
});

it('finds GitHub values someone else controls in workflow scripts', function () {
    $file = (string) tempnam(sys_get_temp_dir(), 'docs');
    file_put_contents($file, implode("\n", [
        '          TAG: ${{ github.event.release.tag_name }}',
        '        if: ${{ github.event_name == \'push\' }}',
        '          git diff "${{ github.event.pull_request.base.sha }}"...HEAD',
        '          echo ${{ github.event.pull_request.title }}',
        '          git diff "${{ github.event.pull_request.base.sha }}" "${{ github.head_ref }}"',
        '          echo ${{ inputs.name }} ${{ github.base_ref }}',
        '          echo ${{ steps.meta.outputs.tags }}',
        '        run: echo ${{ github.ref_name }}',
        '          script: ${{ github.event.issue.title }}',
        '          echo ${{ needs.build.outputs.version }}',
    ]));

    try {
        expect(docsUnsafeWorkflowLines([$file]))->toBe(array_map(fn (int $line): string => basename($file) . ":{$line}", [4, 5, 6, 6, 7, 8, 9, 10]));
    } finally {
        unlink($file);
    }
});

it('names the missing heading of a docs section', function () {
    docsSection(dirname(__DIR__, 2) . '/docs/usage/entries.md', '## Location', '## Nope');
})->throws(RuntimeException::class, "entries.md has no '## Location' or '## Nope' heading.");

it('passes secrets to workflow scripts through env, so a fork without them skips the step', function () {
    $unsafe = [];

    foreach (glob(dirname(__DIR__, 2) . '/.github/workflows/*.yml') ?: [] as $file) {
        foreach (file($file) ?: [] as $number => $line) {
            if (str_contains($line, '${{ secrets.') && !preg_match('/^\s+(?!run:|script:)[\w-]+:\s*\$\{\{[^}]*\}\}\s*$/', $line)) {
                $unsafe[] = basename($file) . ':' . ($number + 1);
            }
        }
    }

    expect($unsafe)->toBe([]);
});
