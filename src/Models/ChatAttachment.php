<?php

namespace Aaix\FilamentChatBubbles\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;

class ChatAttachment extends Model
{
    public $timestamps = false;

    protected $fillable = ['message_id', 'disk', 'dir_path', 'filename', 'extension', 'original_name', 'mime_type', 'media_group', 'size', 'uploaded_by', 'created_at'];

    public ?UploadedFile $uploadedFile = null;

    protected $casts = [
        'size' => 'integer',
        'created_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (ChatAttachment $attachment) {
            if (empty($attachment->dir_path)) {
                $attachment->dir_path = $attachment->buildStoragePath();
            }

            if (empty($attachment->filename)) {
                $attachment->filename = Str::random(32);
            }

            if (empty($attachment->disk)) {
                $attachment->disk = config('filament-chat-bubbles.attachments.disk', 'public');
            }

            if ($attachment->uploadedFile) {
                $attachment->extension = Str::lower($attachment->uploadedFile->getClientOriginalExtension());
                $attachment->mime_type = $attachment->uploadedFile->getMimeType();
                $attachment->size = $attachment->uploadedFile->getSize();
                $attachment->original_name = $attachment->uploadedFile->getClientOriginalName();
                $attachment->media_group = $attachment->detectMediaGroup();
                $attachment->storeOnDisk();

                if ($attachment->isImage()) {
                    try {
                        $attachment->optimizeImage();
                        $attachment->generateThumbnail();
                    } catch (\Throwable) {
                    }
                }
            }
        });

        static::deleting(function (ChatAttachment $attachment) {
            $attachment->deleteFromDisk();
        });
    }

    public function getTable(): string
    {
        return config('filament-chat-bubbles.table_prefix', 'fcb_') . 'attachments';
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'message_id');
    }

    public function setUploadedFile(UploadedFile $file): static
    {
        $this->uploadedFile = $file;

        return $this;
    }

    public function uri(): string
    {
        return "{$this->dir_path}/{$this->filename}.{$this->extension}";
    }

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->uri());
    }

    private const NON_RENDERABLE_IMAGE_MIMES = ['image/vnd.adobe.photoshop', 'image/svg+xml'];

    public function isImage(): bool
    {
        return $this->media_group === 'photo' && !in_array($this->mime_type, self::NON_RENDERABLE_IMAGE_MIMES);
    }

    public function isVideo(): bool
    {
        return $this->media_group === 'video';
    }

    public function isDocument(): bool
    {
        return $this->media_group === 'document';
    }

    public function scopePhotos($query)
    {
        return $query->where('media_group', 'photo');
    }

    public function scopeVideos($query)
    {
        return $query->where('media_group', 'video');
    }

    public function scopeDocuments($query)
    {
        return $query->where('media_group', 'document');
    }

    private function detectMediaGroup(): string
    {
        if (str_starts_with($this->mime_type, 'image/')) {
            return 'photo';
        }
        if (str_starts_with($this->mime_type, 'video/')) {
            return 'video';
        }

        return 'document';
    }

    public function humanSize(): string
    {
        $bytes = $this->size;
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return round($bytes / 1048576, 1) . ' MB';
    }

    public function thumbnailUri(): string
    {
        return "{$this->dir_path}/{$this->filename}_thumb.avif";
    }

    public function thumbnailUrl(): ?string
    {
        if (!$this->isImage()) {
            return null;
        }

        if (!Storage::disk($this->disk)->exists($this->thumbnailUri())) {
            return null;
        }

        return Storage::disk($this->disk)->url($this->thumbnailUri());
    }

    private function optimizeImage(): void
    {
        $disk = Storage::disk($this->disk);
        $source = $disk->path($this->uri());

        $optimized = ImageManager::gd()
            ->read($source)
            ->scaleDown(width: 2000)
            ->toAvif(quality: 75);

        $disk->delete($this->uri());
        $this->extension = 'avif';
        $this->mime_type = 'image/avif';
        $this->size = strlen((string) $optimized);
        $disk->put($this->uri(), (string) $optimized);
    }

    private function generateThumbnail(): void
    {
        $disk = Storage::disk($this->disk);
        $source = $disk->path($this->uri());

        $thumb = ImageManager::gd()
            ->read($source)
            ->scaleDown(width: 400)
            ->toAvif(quality: 60);

        $disk->put($this->thumbnailUri(), (string) $thumb);
    }

    private function buildStoragePath(): string
    {
        $hash = md5(Str::random(16) . '-' . ($this->message_id ?? time()));
        $l1 = substr($hash, 0, 2);
        $l2 = substr($hash, 2, 2);
        $l3 = substr($hash, 4, 2);
        $prefix = config('app.env') === 'production' ? 'prod' : 'dev';

        return "{$prefix}/fcb/{$l1}/{$l2}/{$l3}";
    }

    private function storeOnDisk(): void
    {
        Storage::disk($this->disk)->putFileAs(
            $this->dir_path,
            $this->uploadedFile,
            "{$this->filename}.{$this->extension}",
        );
    }

    private function deleteFromDisk(): void
    {
        $disk = Storage::disk($this->disk);
        $disk->delete($this->uri());
        $disk->delete($this->thumbnailUri());
    }
}
