<?php

namespace Aaix\FilamentChatBubbles\Jobs;

use Aaix\FilamentChatBubbles\Events\LinkPreviewsReady;
use Aaix\FilamentChatBubbles\Models\ChatMessage;
use Aaix\FilamentChatBubbles\Support\LinkPreviewService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class FetchLinkPreviewsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(
        public ChatMessage $message,
    ) {}

    public function handle(LinkPreviewService $service): void
    {
        if ($this->message->isDeleted()) {
            return;
        }

        $urls = $service->extractUrls($this->message->body);

        if (empty($urls)) {
            return;
        }

        $previewIds = [];
        $serialized = [];

        foreach ($urls as $url) {
            $preview = $service->fetchOrCached($url);
            if (!$preview) {
                continue;
            }

            $previewIds[] = $preview->id;
            $serialized[] = [
                'url' => $preview->url,
                'title' => $preview->title,
                'description' => $preview->description,
                'image' => $preview->image_url,
                'siteName' => $preview->site_name,
                'favicon' => $preview->favicon_url,
                'domain' => $preview->domain(),
            ];
        }

        if (empty($previewIds)) {
            return;
        }

        $this->message->linkPreviews()->syncWithoutDetaching($previewIds);

        try {
            LinkPreviewsReady::dispatch($this->message, $serialized);
        } catch (\Throwable) {
        }
    }
}
