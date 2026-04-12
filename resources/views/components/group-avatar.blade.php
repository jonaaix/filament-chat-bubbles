@props(['members', 'size' => 36])
@php
    $nameAttr = config('filament-chat-bubbles.user_name_attribute', 'name');
    $avatarAttr = config('filament-chat-bubbles.user_avatar_attribute', 'profile_picture_url');
    $count = min($members->count(), 4);
    $half = round($size / 2);
@endphp

<div class="rounded-full bg-gray-200 dark:bg-gray-700 overflow-hidden shrink-0" style="width: {{ $size }}px; height: {{ $size }}px;">
    @if($count === 1)
        @php $m = $members->first(); @endphp
        @include('filament-chat-bubbles::components.user-avatar', ['user' => $m, 'size' => $size])
    @elseif($count === 2)
        <div class="flex h-full">
            @foreach($members->take(2) as $m)
                @php
                    $mAvatar = $m->$avatarAttr ?? null;
                    $mInitials = collect(explode(' ', $m->$nameAttr ?? ''))->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->join('');
                @endphp
                @if($mAvatar)
                    <img src="{{ $mAvatar }}" alt="{{ $m->$nameAttr }}" class="object-cover" style="width: {{ $half }}px; height: {{ $size }}px;" />
                @else
                    <span class="inline-flex items-center justify-center bg-primary-100 text-primary-700 font-semibold dark:bg-primary-900 dark:text-primary-400" style="width: {{ $half }}px; height: {{ $size }}px; font-size: {{ round($half * 0.4) }}px;">{{ $mInitials }}</span>
                @endif
            @endforeach
        </div>
    @elseif($count === 3)
        <div class="flex flex-col h-full">
            @php
                $top = $members->first();
                $topAvatar = $top->$avatarAttr ?? null;
                $topInitials = collect(explode(' ', $top->$nameAttr ?? ''))->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->join('');
            @endphp
            <div class="flex justify-center" style="height: {{ $half }}px;">
                @if($topAvatar)
                    <img src="{{ $topAvatar }}" class="object-cover" style="width: {{ $size }}px; height: {{ $half }}px;" />
                @else
                    <span class="inline-flex items-center justify-center bg-primary-100 text-primary-700 font-semibold dark:bg-primary-900 dark:text-primary-400 w-full" style="height: {{ $half }}px; font-size: {{ round($half * 0.4) }}px;">{{ $topInitials }}</span>
                @endif
            </div>
            <div class="flex" style="height: {{ $half }}px;">
                @foreach($members->slice(1, 2) as $m)
                    @php
                        $mAvatar = $m->$avatarAttr ?? null;
                        $mInitials = collect(explode(' ', $m->$nameAttr ?? ''))->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->join('');
                    @endphp
                    @if($mAvatar)
                        <img src="{{ $mAvatar }}" class="object-cover" style="width: {{ $half }}px; height: {{ $half }}px;" />
                    @else
                        <span class="inline-flex items-center justify-center bg-primary-100 text-primary-700 font-semibold dark:bg-primary-900 dark:text-primary-400" style="width: {{ $half }}px; height: {{ $half }}px; font-size: {{ round($half * 0.36) }}px;">{{ $mInitials }}</span>
                    @endif
                @endforeach
            </div>
        </div>
    @else
        <div class="grid grid-cols-2 h-full">
            @foreach($members->take(4) as $m)
                @php
                    $mAvatar = $m->$avatarAttr ?? null;
                    $mInitials = collect(explode(' ', $m->$nameAttr ?? ''))->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->join('');
                @endphp
                @if($mAvatar)
                    <img src="{{ $mAvatar }}" class="object-cover" style="width: {{ $half }}px; height: {{ $half }}px;" />
                @else
                    <span class="inline-flex items-center justify-center bg-primary-100 text-primary-700 font-semibold dark:bg-primary-900 dark:text-primary-400" style="width: {{ $half }}px; height: {{ $half }}px; font-size: {{ round($half * 0.36) }}px;">{{ $mInitials }}</span>
                @endif
            @endforeach
        </div>
    @endif
</div>
