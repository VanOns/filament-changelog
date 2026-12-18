<?php

use Filament\Http\Middleware\Authenticate;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->directory = changelogDirectory();

    File::ensureDirectoryExists($this->directory . '/images');
    file_put_contents($this->directory . '/images/list.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
    file_put_contents($this->directory . '/notes.png', 'outside the images folder');

    actingAsUser();
});

afterEach(function () {
    File::deleteDirectory($this->directory);
});

it('serves an entry image', function () {
    $response = $this->get('/admin/changelog/images/list.png');

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Type', 'image/png');

    expect($response->headers->get('Cache-Control'))->toContain('private', 'max-age=86400');
});

it('sends the content type of the extension, not of the contents', function () {
    file_put_contents($this->directory . '/images/page.png', '<!doctype html><html><body><script>alert(1)</script></body></html>');
    file_put_contents($this->directory . '/images/photo.JPG', 'not really a photo');

    $this->get('/admin/changelog/images/page.png')->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->get('/admin/changelog/images/photo.JPG')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
});

it('returns a 404 for a missing image, another file type or a path outside the images folder', function (string $path) {
    file_put_contents($this->directory . '/images/notes.txt', 'not an image');

    $this->get('/admin/changelog/' . $path)->assertNotFound();
})->with([
    'missing image' => ['images/missing.png'],
    'not an image' => ['images/notes.txt'],
    'parent folder' => ['images/../notes.png'],
    'encoded parent folder' => ['images/%2E%2E/notes.png'],
]);

it('returns a 404 for a symlink that leaves the images folder', function () {
    symlink($this->directory . '/notes.png', $this->directory . '/images/link.png');

    $this->get('/admin/changelog/images/link.png')->assertNotFound();
});

it('returns a 403 when the changelog is turned off', function () {
    config(['filament-changelog.enabled' => false]);

    $this->get('/admin/changelog/images/list.png')->assertForbidden();
});

it('returns a 403 when the user may not open the changelog', function () {
    filament()->getPanel('admin')->getPlugin('filament-changelog')->authorize(fn (): bool => false);

    $this->get('/admin/changelog/images/list.png')->assertForbidden();
});

it('sits behind the panel\'s authentication', function () {
    $route = app('router')->getRoutes()->getByName('filament.admin.changelog.image');

    expect($route->gatherMiddleware())->toContain(Authenticate::class);
});
