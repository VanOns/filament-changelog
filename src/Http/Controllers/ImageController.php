<?php

namespace VanOns\FilamentChangelog\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use VanOns\FilamentChangelog\Changelog;
use VanOns\FilamentChangelog\EntryParser;
use VanOns\FilamentChangelog\Pages\ChangelogPage;

/**
 * Serves entry images from the changelog folder to users who can open the changelog. The content type comes from the
 * extension, never from the contents, so a file can only be served as an image.
 */
class ImageController
{
    public function __invoke(Changelog $changelog, string $path): BinaryFileResponse
    {
        abort_unless(ChangelogPage::canAccess(), 403);

        $file = $changelog->imagePath($path);

        abort_if($file === null, 404);

        $headers = [
            'Content-Type' => EntryParser::IMAGE_EXTENSIONS[strtolower(pathinfo($path, PATHINFO_EXTENSION))],
            'X-Content-Type-Options' => 'nosniff',
        ];

        return response()->file($file, $headers)
            ->setPrivate()
            ->setMaxAge(86400);
    }
}
