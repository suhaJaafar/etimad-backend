<?php

namespace App\Services\DocumentAnalysis;

use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentFile;
use App\Services\DocumentFileService;
use Illuminate\Support\Facades\Storage;
use Imagick;
use ImagickException;

/**
 * Turns a document's files into the JPEG images a vision model reads: the pages of a PDF (with Ghostscript), and
 * photos in any format the server's ImageMagick reads (HEIC with libheif), turned upright and scaled down. A file it
 * can't read is left out.
 */
class DocumentImages
{
    /**
     * Enough for both sides of two cards, or the first pages of a contract; more slows the model without helping.
     */
    public const MAX_IMAGES = 6;

    /**
     * The longest side of an image, in pixels: still sharp enough to read a card.
     */
    public const MAX_SIDE = 1600;

    /**
     * @return list<string> JPEG images, in the document's file order
     */
    public function of(ApplicationDocument $document): array
    {
        $images = [];

        foreach ($document->files as $file) {
            foreach ($this->convert($file, self::MAX_IMAGES - count($images)) as $image) {
                $images[] = $image;
            }

            if (count($images) >= self::MAX_IMAGES) {
                break;
            }
        }

        return $images;
    }

    /**
     * @return list<string>
     */
    private function convert(ApplicationDocumentFile $file, int $limit): array
    {
        $contents = Storage::disk(DocumentFileService::DISK)->get($file->path);

        if ($contents === null) {
            return [];
        }

        if (! extension_loaded('imagick')) {
            return in_array($file->mime_type, ['image/jpeg', 'image/png'], true) ? [$contents] : [];
        }

        $source = (string) tempnam(sys_get_temp_dir(), 'etimad-analysis-');

        try {
            file_put_contents($source, $contents);
            $imagick = new Imagick;

            if ($file->mime_type === 'application/pdf') {
                $imagick->setResolution(150, 150);
                $imagick->readImage("pdf:{$source}[0-".($limit - 1).']');
            } else {
                $imagick->readImage($source);
            }

            $images = [];

            foreach ($imagick as $frame) {
                $images[] = $this->jpeg($frame->getImage());

                if (count($images) >= $limit) {
                    break;
                }
            }

            return $images;
        } catch (ImagickException) {
            return [];
        } finally {
            @unlink($source);
        }
    }

    private function jpeg(Imagick $image): string
    {
        $image->autoOrient();
        $image->setImageBackgroundColor('white');
        $image = $image->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);

        if (max($image->getImageWidth(), $image->getImageHeight()) > self::MAX_SIDE) {
            $image->thumbnailImage(self::MAX_SIDE, self::MAX_SIDE, true);
        }

        $image->setImageFormat('jpeg');
        $image->setImageCompressionQuality(85);
        $image->stripImage();

        return $image->getImageBlob();
    }
}
