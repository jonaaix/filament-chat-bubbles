@props(['conversation', 'currentUserId'])
@php
    $nameAttr = config('filament-chat-bubbles.user_name_attribute', 'name');
    $avatarAttr = config('filament-chat-bubbles.user_avatar_attribute', 'profile_picture_url');
    $other = $conversation->otherParticipant($currentUserId);
    $otherUser = $other?->user;
    $lastMsg = $conversation->messages->first();
    $otherName = $otherUser?->$nameAttr ?? '';
    $otherAvatar = $otherUser?->$avatarAttr ?? '';
    $otherInitials = collect(explode(' ', $otherName))->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->join('');
@endphp

@if($otherUser)
    <button
        wire:click="openSidebarConversation({{ $conversation->id }})"
        data-chat='@json(['name' => $otherName, 'avatar' => $otherAvatar, 'initials' => $otherInitials])'
        x-on:click="Object.assign($store.fcb, JSON.parse($el.dataset.chat)); $store.fcb.chatId = {{ $conversation->id }}; $store.fcb.view = 'chat'"
        type="button"
        class="flex w-full items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition text-left"
    >
        @include('filament-chat-bubbles::components.user-avatar', ['user' => $otherUser, 'size' => 36])
        <div class="flex-1 min-w-0">
            <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ $otherUser->$nameAttr }}</p>
            @if($lastMsg)
                <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ \Illuminate\Support\Str::limit($lastMsg->body, 50) }}</p>
            @endif
        </div>
        @if($lastMsg)
            <span class="text-[10px] text-gray-400 dark:text-gray-500 shrink-0">{{ $lastMsg->created_at?->diffForHumans(short: true) }}</span>
        @endif
    </button>
@endif
