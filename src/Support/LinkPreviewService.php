<?php

namespace Aaix\FilamentChatBubbles\Support;

use Aaix\FilamentChatBubbles\Models\ChatLinkPreview;
use Illuminate\Support\Facades\Http;

class LinkPreviewService
{
    public function extractUrls(string $body): array
    {
        preg_match_all(
            '#https?://[^\s<>\[\]"\']+#i',
            $body,
            $matches
        );

        $max = config('filament-chat-bubbles.link_previews.max_per_message', 3);

        return array_slice(array_unique($matches[0] ?? []), 0, $max);
    }

    public function fetchOrCached(string $url): ?ChatLinkPreview
    {
        $cacheDays = config('filament-chat-bubbles.link_previews.cache_days', 7);

        $existing = ChatLinkPreview::where('url', $url)
            ->where('fetched_at', '>=', now()->subDays($cacheDays))
            ->first();

        if ($existing) {
            return $existing;
        }

        return $this->fetch($url);
    }

    public function fetch(string $url): ?ChatLinkPreview
    {
        if ($this->isBlockedUrl($url)) {
            return null;
        }

        $timeout = config('filament-chat-bubbles.link_previews.timeout', 2);

        try {
            $response = Http::timeout($timeout)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; bot)'])
                ->withOptions(['allow_redirects' => ['max' => 3, 'protocols' => ['https', 'http']]])
                ->get($url);

            if (!$response->successful()) {
                return null;
            }

            $html = $response->body();
            $meta = $this->parseOpenGraph($html);

            if (!$meta['title']) {
                return null;
            }

            return ChatLinkPreview::updateOrCreate(
                ['url' => $url],
                [
                    'title' => $meta['title'],
                    'description' => $meta['description'],
                    'image_url' => $meta['image'],
                    'site_name' => $meta['site_name'],
                    'favicon_url' => $this->buildFaviconUrl($url),
                    'fetched_at' => now(),
                ]
            );
        } catch (\Throwable) {
            return null;
        }
    }

    protected function parseOpenGraph(string $html): array
    {
        $meta = ['title' => null, 'description' => null, 'image' => null, 'site_name' => null];

        $mapping = [
            'og:title' => 'title',
            'twitter:title' => 'title',
            'og:description' => 'description',
            'twitter:description' => 'description',
            'og:image' => 'image',
            'twitter:image' => 'image',
            'og:site_name' => 'site_name',
        ];

        preg_match_all(
            '/<meta\s[^>]*(?:property|name)=["\']([^"\']+)["\'][^>]*content=["\']([^"\']*)["\'][^>]*\/?>/is',
            $html,
            $matches,
            PREG_SET_ORDER
        );

        foreach ($matches as $match) {
            $key = $mapping[$match[1]] ?? null;
            if ($key && !$meta[$key]) {
                $meta[$key] = html_entity_decode(trim($match[2]), ENT_QUOTES, 'UTF-8');
            }
        }

        // content before property
        preg_match_all(
            '/<meta\s[^>]*content=["\']([^"\']*)["\'][^>]*(?:property|name)=["\']([^"\']+)["\'][^>]*\/?>/is',
            $html,
            $matches,
            PREG_SET_ORDER
        );

        foreach ($matches as $match) {
            $key = $mapping[$match[2]] ?? null;
            if ($key && !$meta[$key]) {
                $meta[$key] = html_entity_decode(trim($match[1]), ENT_QUOTES, 'UTF-8');
            }
        }

        if (!$meta['title']) {
            preg_match('/<title[^>]*>([^<]+)<\/title>/is', $html, $titleMatch);
            if ($titleMatch) {
                $meta['title'] = html_entity_decode(trim($titleMatch[1]), ENT_QUOTES, 'UTF-8');
            }
        }

        return $meta;
    }

    protected function isBlockedUrl(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (!$host) {
            return true;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return true;
        }

        $blockedDomains = config('filament-chat-bubbles.link_previews.blocked_domains', []);

        return in_array($host, $blockedDomains);
    }

    protected function buildFaviconUrl(string $url): string
    {
        $parsed = parse_url($url);

        return ($parsed['scheme'] ?? 'https') . '://' . ($parsed['host'] ?? '') . '/favicon.ico';
    }
}
