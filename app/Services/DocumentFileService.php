<?php

namespace App\Services;

use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentFile;
use App\Models\Inspection;
use App\Models\InspectionPhoto;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Keeps the applicants' documents and the inspectors' photos on the private disk and hands out short-lived signed links to them, so an ID card
 * is never reachable at a public address. The rest of the app never touches the disk directly.
 */
class DocumentFileService
{
    /**
     * The private disk that holds the files; they are reached only through signed URLs.
     */
    public const DISK = 'local';

    public const URL_MINUTES = 30;

    /**
     * Store the uploads after the files the document already has, keeping the upload order.
     *
     * @param  list<UploadedFile>  $uploads
     */
    public function store(ApplicationDocument $document, array $uploads): void
    {
        $this->storeInto($document->files(), $uploads, "applications/{$document->application_id}/{$document->id}");
    }

    /**
     * Store the inspector's photos after the ones the inspection already has, keeping the upload order. They live with
     * the application's documents, so deleting the application removes them too.
     *
     * @param  list<UploadedFile>  $uploads
     */
    public function storePhotos(Inspection $inspection, array $uploads): void
    {
        $this->storeInto($inspection->photos(), $uploads, "applications/{$inspection->application_id}/inspection");
    }

    /**
     * A signed URL to view or download the file, valid for a short time.
     */
    public function url(ApplicationDocumentFile|InspectionPhoto $file): string
    {
        return Storage::disk(self::DISK)->temporaryUrl($file->path, now()->addMinutes(self::URL_MINUTES));
    }

    /**
     * Remove stored files from the disk.
     *
     * @param  list<string>  $paths
     */
    public function delete(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk(self::DISK)->delete($paths);
        }
    }

    /**
     * Remove every file of an application from the disk.
     */
    public function deleteApplication(int $applicationId): void
    {
        Storage::disk(self::DISK)->deleteDirectory("applications/{$applicationId}");
    }

    /**
     * Store the uploads in the directory and record each as a row of the relation, after the rows it has. A file whose
     * row is rolled back, because a later upload or anything else in the transaction failed, is removed from the disk with it.
     *
     * @param  HasMany<ApplicationDocumentFile|InspectionPhoto, ApplicationDocument|Inspection>  $files  rows with path, original_name, mime_type, size and sort_order
     * @param  list<UploadedFile>  $uploads
     */
    private function storeInto(HasMany $files, array $uploads, string $directory): void
    {
        $order = (int) $files->max('sort_order');

        foreach ($uploads as $upload) {
            $path = $this->put($upload, $directory);
            DB::afterRollBack(fn () => $this->delete([$path]));

            $files->create([
                'path' => $path,
                'original_name' => mb_substr($upload->getClientOriginalName(), 0, 255),
                'mime_type' => (string) $upload->getMimeType(),
                'size' => (int) $upload->getSize(),
                'sort_order' => ++$order,
            ]);
        }
    }

    /**
     * Store one upload under a random name with the extension of its content. The disk doesn't throw
     * (config/filesystems.php), so a write it couldn't make, on a full disk for one, comes back as false.
     */
    private function put(UploadedFile $upload, string $directory): string
    {
        $path = $upload->store($directory, self::DISK);

        if ($path === false) {
            throw new RuntimeException("An upload could not be written to [{$directory}] on the [".self::DISK.'] disk.');
        }

        return $path;
    }
}
