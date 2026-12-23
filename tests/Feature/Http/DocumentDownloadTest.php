<?php

use App\Models\Application;
use App\Models\DocumentType;
use App\Services\DocumentFileService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

it('serves an uploaded document only through its signed, short-lived link', function () {
    // The real private disk, in a scratch folder: a faked disk would not build the signed links under test.
    $root = storage_path('framework/testing/disks/signed-links');
    File::deleteDirectory($root);
    config(['filesystems.disks.'.DocumentFileService::DISK.'.root' => $root]);
    Storage::forgetDisk(DocumentFileService::DISK);

    $application = Application::factory()->create();
    $url = $this->actingAs($application->user, 'user')->postJson('/api/user/my/application/documents', ['document_type_id' => DocumentType::factory()->create()->id, 'files' => [scan('lease.pdf', 20)]])
        ->assertCreated()
        ->json('data.documents.0.document.files.0.url');

    $this->get($url)
        ->assertOk()
        ->assertHeader('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; sandbox");

    $this->get(Str::before($url, '?'))->assertForbidden();
    $this->get(Str::replaceLast('signature=', 'signature=0', $url))->assertForbidden();

    $this->travel(DocumentFileService::URL_MINUTES + 1)->minutes();
    $this->get($url)->assertForbidden();

    File::deleteDirectory($root);
});
