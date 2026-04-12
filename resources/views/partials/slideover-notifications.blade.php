<div x-show="$store.fcb.view === 'notifications'" x-cloak
    x-transition:enter="transition ease-out duration-120"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-75"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
>
    {{-- Push Toggle --}}
    <div class="mb-6" x-data="{
        pushEnabled: Notification.permission === 'granted' && localStorage.getItem('fcb_push_enabled') !== 'false',
        async toggle() {
            if (this.pushEnabled) {
                try {
                    const reg = await navigator.serviceWorker.ready;
                    const sub = await reg.pushManager.getSubscription();
                    if (sub) {
                        const endpoint = sub.endpoint;
                        await sub.unsubscribe();
                        await fetch('/webpush/unsubscribe', {
                            method: 'DELETE',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' },
                            body: JSON.stringify({ endpoint })
                        });
                    }
                } catch {}
                localStorage.setItem('fcb_push_enabled', 'false');
                this.pushEnabled = false;
                $dispatch('fcb-load-subscriptions');
            } else {
                await fcbRegisterPush(true);
                this.pushEnabled = Notification.permission === 'granted';
                localStorage.setItem('fcb_push_enabled', 'true');
                $dispatch('fcb-load-subscriptions');
            }
        }
    }">
        <div class="flex items-center justify-between rounded-lg border border-gray-200 dark:border-gray-700 p-4">
            <div>
                <p class="text-sm font-medium text-gray-900 dark:text-white">{{ __('Push Notifications') }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ __('Receive notifications when you get new messages') }}</p>
            </div>
            <button
                x-on:click="toggle()"
                type="button"
                class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none"
                :class="pushEnabled ? 'bg-primary-500' : 'bg-gray-200 dark:bg-gray-700'"
            >
                <span :class="pushEnabled ? 'translate-x-5' : 'translate-x-0'" class="pointer-events-none inline-block h-5 w-5 rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"></span>
            </button>
        </div>
        <p x-show="Notification.permission === 'denied'" class="mt-2 text-xs text-red-500">
            {{ __('Notifications are blocked. Please enable them in your browser settings.') }}
        </p>
    </div>

    {{-- Registered Devices --}}
    <div>
        <h3 class="text-sm font-medium text-gray-900 dark:text-white mb-3">{{ __('Registered Devices') }}</h3>
        <div class="space-y-2" x-data="{ subscriptions: [], currentEndpoint: null }" x-init="
            if (navigator.serviceWorker) {
                navigator.serviceWorker.ready.then(reg => reg.pushManager.getSubscription()).then(sub => {
                    if (sub) currentEndpoint = sub.endpoint;
                });
            }
        " @fcb-load-subscriptions.window="$wire.fetchPushSubscriptions().then(s => subscriptions = s)">
            <template x-for="sub in subscriptions" :key="sub.id">
                <div class="flex items-center justify-between rounded-lg border border-gray-200 dark:border-gray-700 px-4 py-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedComputerDesktop" class="h-5 w-5 text-gray-400 shrink-0" />
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-900 dark:text-white">
                                <span x-text="sub.browser"></span>
                                <span x-show="currentEndpoint === sub.endpoint" class="ml-1 text-xs text-primary-500 font-normal">({{ __('this browser') }})</span>
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-400" x-text="sub.updatedAt"></p>
                        </div>
                    </div>
                    <button
                        x-on:click="
                            if (currentEndpoint === sub.endpoint) {
                                navigator.serviceWorker.ready.then(reg => reg.pushManager.getSubscription()).then(s => { if (s) s.unsubscribe(); });
                                currentEndpoint = null;
                            }
                            $wire.deletePushSubscriptionById(sub.id).then(() => { subscriptions = subscriptions.filter(s => s.id !== sub.id) });
                        "
                        type="button"
                        class="shrink-0 p-1 text-gray-400 hover:text-red-500 transition"
                    >
                        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedTrash" class="h-4 w-4" />
                    </button>
                </div>
            </template>
            <div x-show="!subscriptions.length" class="text-center py-8 text-gray-400">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedDevicePhoneMobile" class="h-10 w-10 mx-auto mb-2" />
                <p class="text-sm">{{ __('No devices registered') }}</p>
            </div>
        </div>
    </div>
</div>
