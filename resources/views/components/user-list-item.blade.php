@props(['user', 'wireClick'])
@php
    $nameAttr = config('filament-chat-bubbles.user_name_attribute', 'name');
    $avatarAttr = config('filament-chat-bubbles.user_avatar_attribute', 'profile_picture_url');
    $userName = $user->$nameAttr ?? '';
    $userAvatar = $user->$avatarAttr ?? '';
    $userInitials = collect(explode(' ', $userName))->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->join('');
@endphp

<button
    wire:click="{{ $wireClick }}"
    data-chat='@json(['name' => $userName, 'avatar' => $userAvatar, 'initials' => $userInitials])'
    x-on:click="Object.assign($store.fcb, JSON.parse($el.dataset.chat)); $store.fcb.chatId = null; $store.fcb.view = 'chat'"
    type="button"
    class="flex w-full items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition text-left"
>
    @include('filament-chat-bubbles::components.user-avatar', ['user' => $user, 'size' => 36])
    <span class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ $user->$nameAttr }}</span>
</button>
