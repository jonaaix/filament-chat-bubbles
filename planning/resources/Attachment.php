<?php


use App\Enums\DiskEnum;
use App\Enums\MediaGroupIdEnum;
use App\Helpers\NiceFile;
use App\Models\Traits\HasProperties;
use App\Services\App\AttachmentService;
use App\Services\ImageEngine\ImageEngineClient;
use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Log;
use Mimey\MimeTypes;
use Storage;

class Attachment extends \App\Models\BaseModel
{
    use HasFactory;
    use SoftDeletes;
    use HasProperties;

    public UploadedFile $uploadedFile;

    /* -------------------------------------------------------------------------- */
    /*                                  Relations                                 */
    /* -------------------------------------------------------------------------- */

    /**
     * Get the parent attachmentable model.
     */
    public function attachmentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function mediaGroup(): BelongsTo
    {
        return $this->belongsTo(\App\Models\MediaGroup::class);
    }

    /* -------------------------------------------------------------------------- */
    /*                                   Appends                                  */
    /* -------------------------------------------------------------------------- */
    public function getUriAttribute(): string
    {
        return "{$this->dir_path}/{$this->filename}.{$this->extension}";
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk(DiskEnum::MEDIA)->url($this->uri);
    }

    /**
     * Only works for images
     */
    public function getSizeUrlsAttribute(): array
    {
        // Hardcoded due to performance reasons, possibly a bug source
        $photoMediaGroupId = 2;
        if ($this->media_group_id !== $photoMediaGroupId) {
            return [];
        }

        $imageEngine = new ImageEngineClient();
        $urls = [];
        $sizes = config('custom.image_sizes');

        foreach ($sizes as $size) {
            $urls[$size] = $imageEngine->getCdnUrl($this->uri, ['w' => $size, 'fm' => 'webp']);
        }
        $urls['original'] = $this->url;

        return $urls;
    }

    /* -------------------------------------------------------------------------- */
    /*                                  Lifecycle                                 */
    /* -------------------------------------------------------------------------- */
    protected static function boot(): void
    {
        \App\Models\BaseModel::boot();

        static::creating(function (Attachment $attachment) {
            if (empty($attachment->uploadedFile) && empty($attachment->origin_url)) {
                throw new Exception('You must provide either an uploaded file or an origin URL');
            }

            if (empty($attachment->path)) {
                $attachment->dir_path = $attachment->getStorageFolder();
            }

            if (empty($attachment->filename)) {
                $attachment->filename = Str::random(32);
            }

            if (empty($attachment->disk)) {
                $attachment->disk = DiskEnum::MEDIA;
            }

            if (!empty($attachment->uploadedFile)) {
                $attachment->extension = Str::lower($attachment->uploadedFile->getClientOriginalExtension());
                // $attachment->mime_type = $attachment->uploadedFile->getClientMimeType();
                // Unsafe variant but fix for application/octet-stream issue
                $attachment->mime_type = (new MimeTypes())->getMimeType($attachment->extension);
                $attachment->size_kb = $attachment->uploadedFile->getSize();
                $attachment->storeFileOnDisk();
                $attachment->fetched_at = now();
            }
        });

        static::updating(function (Attachment $attachment) {
            if ($attachment->isDirty('filename')) {
                // Rename the file on S3
                Storage::disk(DiskEnum::MEDIA)->move(
                    $attachment->uri,
                    "{$attachment->dir_path}/{$attachment->filename}.{$attachment->extension}",
                );
            }
        });

        static::deleting(function (Attachment $attachment) {
            $attachment->deleteFromDisk();
        });
    }

    /* -------------------------------------------------------------------------- */
    /*                                  Functions                                 */
    /* -------------------------------------------------------------------------- */
    public function setUploadedFile(UploadedFile $file): Attachment
    {
        return tap($this, static fn (Attachment $m) => ($m->uploadedFile = $file));
    }

    public function setPublic(): Attachment
    {
        return tap($this, static fn (Attachment $m) => ($m->is_public = true));
    }

    public function setPrivate(): Attachment
    {
        return tap($this, static fn (Attachment $m) => ($m->is_public = false));
    }

    public function categorizeAsPhoto(): Attachment
    {
        return tap($this, static fn (Attachment $m) => ($m->media_group_id = MediaGroupIdEnum::Photos));
    }

    public function categorizeAsVideo(): Attachment
    {
        return tap($this, static fn (Attachment $m) => ($m->media_group_id = MediaGroupIdEnum::Videos));
    }

    public function categorizeAsDocument(): Attachment
    {
        return tap($this, static fn (Attachment $m) => ($m->media_group_id = MediaGroupIdEnum::Documents));
    }

    public function generateImageSizes(): Attachment
    {
        return tap($this, static fn (Attachment $m) => AttachmentService::generateImageSizes($m));
    }

    public function getThumbnailUrl(): string
    {
        if ($this->media_group_id !== MediaGroupIdEnum::Photos) {
            return '';
        }
        return $this->size_urls[250];
    }

    public function getMediumUrl(): string
    {
        if ($this->media_group_id !== MediaGroupIdEnum::Photos) {
            return '';
        }
        return $this->size_urls[500];
    }

    public function getLargeUrl(): string
    {
        if ($this->media_group_id !== MediaGroupIdEnum::Photos) {
            return '';
        }
        return $this->size_urls[2000];
    }

    private function deleteFromDisk(): bool
    {
        if (config('app.env') === 'local') {
            if (str_starts_with($this->dir_path, '/prod') || str_starts_with($this->dir_path, 'prod')) {
                throw new Exception('You cannot delete production files');
            }
        }

        if ($this->media_group_id === MediaGroupIdEnum::Photos) {
            $imageEngine = new ImageEngineClient();
            $imageEngine->deleteCache($this->uri);
        }

        return Storage::disk(DiskEnum::MEDIA)->delete($this->dir_path);
    }

    private function storeFileOnDisk(): void
    {
        Storage::disk(DiskEnum::MEDIA)->putFileAs($this->dir_path, $this->uploadedFile, "{$this->filename}.{$this->extension}", [
           'visibility' => $this->is_public ? 'public' : 'private',
        ]);
    }

    private function getStorageFolder(): string
    {
        $entityType = $this->attachmentable_type ? strtolower(class_basename($this->attachmentable_type)) : 'any';
        $entityId = $this->attachmentable_id ?? time();

        $salt = config('custom.media_url_salt');
        $hash = md5("{$salt}-{$entityId}");

        // Create a two-level directory structure using the hash
        $firstLevel = substr($hash, 0, 2);
        $secondLevel = substr($hash, 2, 2);
        $restHash = substr($hash, 4);

        $prefix = config('app.env') === 'production' ? 'prod' : 'dev';
        $filePath = "$prefix/attachments/{$entityType}/{$firstLevel}/{$secondLevel}/{$restHash}";

        return $filePath;
    }

    public function fetchDeferred(bool $skipStoreOnDisk = false): void
    {
        if (empty($this->origin_url)) {
            throw new Exception('Origin URL is required');
        }

        if ($this->fetched_at) {
            Log::info("Attachment {$this->id} has already been fetched");
            return;
        }

        if ($skipStoreOnDisk) {
            // Create a fake attachment to store in the DB
            $pathStr = parse_url($this->origin_url, PHP_URL_PATH);
            $pathInfo = $pathStr ? pathinfo($pathStr) : [];

            $this->extension = $pathInfo['extension'] ?? 'bin';
            $this->mime_type = 'application/x-deferred-dev-skip';
            $this->size_kb = 0;
            $this->internal_note = 'Skipped download & store (Dev/Test Environment)';
            $this->fetched_at = now();

            $this->save();
            return;
        }

        $tempFile = NiceFile::make();
        try {
            $tempFile->putFromHttp($this->origin_url);
        } catch (\Throwable $e) {
            if (method_exists($e, 'getResponse') && $e->getResponse()) {
                // Common in Guzzle and Laravel HTTP Client
                $httpStatus = $e->getResponse()->getStatusCode();
            } elseif (property_exists($e, 'response') && $e->response) {
                // Alternative Laravel Wrapper access
                $httpStatus = $e->response->status();
            } else {
                // Fallback to exception code if it's a valid non-zero integer
                $code = $e->getCode();
                $httpStatus = (is_int($code) && $code > 0) ? $code : 500;
            }

            $this->http_status = $httpStatus;
            $this->internal_note = $e->getMessage();
            $this->save();
            $tempFile->delete();

            throw $e;
        }

        // Reject files < 2KB
        //      if ($tempFile->getFile()->getSize() < 2048) {
        //         $this->internal_note = 'File is too small';
        //         $this->save();
        //         $tempFile->delete();
        //
        //         throw new \Exception('File is too small');
        //      }

        $this->mime_type = $tempFile->getFile()->getMimeType();
        $this->extension = (new MimeTypes())->getExtension($this->mime_type);
        $this->size_kb = $tempFile->getFile()->getSize() / 1024;

        $this->setUploadedFile($tempFile->getUploadedFile());
        $this->storeFileOnDisk();
        $this->fetched_at = now();
        $this->http_status = 200;
        $this->save();

        $tempFile->delete();
    }
}
