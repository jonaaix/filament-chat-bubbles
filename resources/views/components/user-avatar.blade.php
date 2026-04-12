@props(['user', 'size' => 36, 'showPresence' => false])
@php
    $nameAttr = config('filament-chat-bubbles.user_name_attribute', 'name');
    $avatarAttr = config('filament-chat-bubbles.user_avatar_attribute', 'profile_picture_url');
    $name = $user->$nameAttr ?? '';
    $avatar = $user->$avatarAttr ?? null;
    $initials = collect(explode(' ', $name))->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->join('');
@endphp

<span class="relative inline-flex shrink-0" style="width: {{ $size }}px; height: {{ $size }}px;">
    @if($avatar)
        <img
            src="{{ $avatar }}"
            alt="{{ $name }}"
            class="rounded-full object-cover"
            style="width: {{ $size }}px; height: {{ $size }}px;"
        />
    @else
        <span
            class="inline-flex items-center justify-center rounded-full bg-primary-100 text-primary-700 font-semibold dark:bg-primary-900 dark:text-primary-400"
            style="width: {{ $size }}px; height: {{ $size }}px; font-size: {{ round($size * 0.36) }}px;"
        >{{ $initials }}</span>
    @endif
    @if($showPresence)
        @include('filament-chat-bubbles::components.presence-dot', ['userIdExpr' => $user->id])
    @endif
</span>
