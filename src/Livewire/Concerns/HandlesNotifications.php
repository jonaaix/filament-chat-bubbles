<?php

namespace Aaix\FilamentChatBubbles\Livewire\Concerns;

use Illuminate\Support\Facades\Auth;
use NotificationChannels\WebPush\PushSubscription;

trait HandlesNotifications
{
    public function fetchPushSubscriptions(): array
    {
        $user = Auth::user();
        if (!$user) {
            return [];
        }

        return $user->pushSubscriptions()
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (PushSubscription $sub) => [
                'id' => $sub->id,
                'endpoint' => $sub->endpoint,
                'browser' => $this->detectBrowser($sub->endpoint),
                'updatedAt' => $sub->updated_at?->diffForHumans(),
                'isCurrent' => false,
            ])
            ->values()
            ->toArray();
    }

    public function deletePushSubscriptionById(int $id): void
    {
        $user = Auth::user();
        if (!$user) {
            return;
        }

        $user->pushSubscriptions()->where('id', $id)->delete();
    }

    private function detectBrowser(string $endpoint): string
    {
        if (str_contains($endpoint, 'fcm.googleapis.com') || str_contains($endpoint, 'google.com')) {
            return 'Chrome';
        }
        if (str_contains($endpoint, 'mozilla.com') || str_contains($endpoint, 'push.services.mozilla.com')) {
            return 'Firefox';
        }
        if (str_contains($endpoint, 'windows.com') || str_contains($endpoint, 'notify.windows.com')) {
            return 'Edge';
        }
        if (str_contains($endpoint, 'apple.com') || str_contains($endpoint, 'push.apple.com')) {
            return 'Safari';
        }

        return __('Unknown Browser');
    }
}
