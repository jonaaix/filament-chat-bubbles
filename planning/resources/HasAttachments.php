<?php


use App\Enums\MediaGroupIdEnum;
use App\Models\Attachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Trait HasAttachments
 */
trait HasAttachments
{
    /* -------------------------------------------------------------------------- */
    /*                                    Hooks                                   */
    /* -------------------------------------------------------------------------- */

    protected function initializeHasAttachments(): void
    {
        // Initialize something
    }

    public static function bootHasAttachments(): void
    {
        static::deleting(static function ($model) {
            if (!method_exists($model, 'runSoftDelete') || $model->isForceDeleting()) {
                $model->attachments()->delete();
            }
        });
    }

    /* -------------------------------------------------------------------------- */
    /*                                  Relations                                 */
    /* -------------------------------------------------------------------------- */

    /**
     * Attachments of the Model
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachmentable');
    }

    /**
     * Get Photos
     */
    public function photos(): MorphMany
    {
        return $this->mediaGroupAttachments(MediaGroupIdEnum::Photos);
    }

    /**
     * Get Videos
     */
    public function videos(): MorphMany
    {
        return $this->mediaGroupAttachments(MediaGroupIdEnum::Videos);
    }

    /**
     * Get Documents
     */
    public function documents(): MorphMany
    {
        return $this->mediaGroupAttachments(MediaGroupIdEnum::Documents);
    }

    /**
     * Get Attachments
     */
    public function mediaGroupAttachments(?int $mediaGroupId = null): MorphMany
    {
        $query = $this->attachments();
        if ($mediaGroupId) {
            $query->where('media_group_id', '=', $mediaGroupId);
        }

        return $query;
    }

    /* -------------------------------------------------------------------------- */
    /*                                  Functions                                 */
    /* -------------------------------------------------------------------------- */

    /**
     * Add Attachment
     * Required:
     */
    public function addAttachment(Attachment $attachment): Attachment|Model
    {
        $attachment->attachmentable_type = static::class;
        $attachment->attachmentable_id = $this->id;
        $attachment->save();

        return $attachment;
    }

    /**
     * Add Deferred Document
     * Required:
     * - originUrl OR setUploadedFile
     * Optional:
     * - name
     * - isPublic
     * - identifier
     */
    public function addDocument(Attachment $document): Attachment|Model
    {
        $document->media_group_id = MediaGroupIdEnum::Documents;
        return $this->addAttachment($document);
    }

    /**
     * Add Deferred Photo
     * Required:
     * - originUrl OR setUploadedFile
     * Optional:
     * - name
     * - isPublic
     */
    public function addPhoto(Attachment $photo): Attachment|Model
    {
        $photo->media_group_id = MediaGroupIdEnum::Photos;
        return $this->addAttachment($photo);
    }
}
