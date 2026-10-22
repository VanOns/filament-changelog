<?php

namespace VanOns\FilamentChangelog\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use VanOns\FilamentChangelog\Changelog;
use VanOns\FilamentChangelog\Pages\ChangelogPage;

class ImageController
{
    public function __invoke(Changelog $changelog, string $path): BinaryFileResponse
    {
        abort_unless(ChangelogPage::canAccess(), 403);

        $file = $changelog->imagePath($path);

        abort_if($file === null, 404);

        return response()->file($file, [
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
