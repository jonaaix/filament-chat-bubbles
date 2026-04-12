@props(['avatarExpr', 'nameExpr', 'initialsExpr', 'userIdExpr' => 'null', 'size' => 36, 'showPresence' => false])

<span class="relative inline-flex shrink-0" style="width: {{ $size }}px; height: {{ $size }}px;">
    <template x-if="{{ $avatarExpr }}">
        <img :src="{{ $avatarExpr }}" :alt="{{ $nameExpr }}" class="rounded-full object-cover" style="width: {{ $size }}px; height: {{ $size }}px;" />
    </template>
    <template x-if="!{{ $avatarExpr }}">
        <span class="inline-flex items-center justify-center rounded-full bg-primary-100 text-primary-700 font-semibold dark:bg-primary-900 dark:text-primary-400" style="width: {{ $size }}px; height: {{ $size }}px; font-size: {{ round($size * 0.36) }}px;" x-text="{{ $initialsExpr }}"></span>
    </template>
    @if($showPresence)
    <template x-if="{{ $userIdExpr }}">
        <span
            x-show="$store.fcb.presenceStatus({{ $userIdExpr }}) !== 'offline'"
            :class="$store.fcb.presenceStatus({{ $userIdExpr }}) === 'online' ? 'bg-green-500' : 'bg-amber-400'"
            class="fcb-presence-dot absolute -bottom-0.5 -right-0.5 block rounded-full ring-2 ring-white dark:ring-gray-900"
            style="width: {{ $size >= 32 ? 10 : 8 }}px; height: {{ $size >= 32 ? 10 : 8 }}px;"
        ></span>
    </template>
    @endif
</span>
