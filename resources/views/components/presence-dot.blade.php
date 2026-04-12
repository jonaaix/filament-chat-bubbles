@props(['userIdExpr'])

<span
    x-show="$store.fcb.presenceStatus({{ $userIdExpr }}) !== 'offline'"
    class="fcb-presence-dot absolute -bottom-0.5 -right-0.5 block rounded-full ring-2 ring-white dark:ring-gray-900"
    :class="{
        'bg-green-500': $store.fcb.presenceStatus({{ $userIdExpr }}) === 'online',
        'bg-amber-400': $store.fcb.presenceStatus({{ $userIdExpr }}) === 'idle',
    }"
    style="width: 10px; height: 10px;"
></span>
