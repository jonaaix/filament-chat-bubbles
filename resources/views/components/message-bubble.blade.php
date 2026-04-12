@props(['message', 'isOwn'])

@php
    $groupedReactions = $message->reactions->groupBy('emoji')->map(fn ($r) => [
        'count' => $r->count(),
        'reacted' => $r->contains('user_id', auth()->id()),
    ]);
    $hasReactions = $groupedReactions->isNotEmpty();
@endphp

<div class="group flex {{ $isOwn ? 'justify-end' : 'justify-start' }}" data-msg-id="{{ $message->id }}" data-msg-own="{{ $isOwn ? 'true' : 'false' }}" x-data="{ showEmojis: false }">
    <div class="relative max-w-[80%]">
        @include('filament-chat-bubbles::components.emoji-picker', ['message' => $message, 'isOwn' => $isOwn])

        <div @class([
            'fcb-msg-bubble rounded-2xl px-3 py-1.5 text-sm transition-shadow duration-500',
            'bg-primary-50 text-primary-900 dark:bg-primary-500/15 dark:text-primary-100 rounded-br-sm' => $isOwn,
            'bg-gray-100 text-gray-900 dark:bg-gray-800 dark:text-gray-100 rounded-bl-sm' => !$isOwn,
        ])>
            <div class="flex items-end gap-2">
                <p class="whitespace-pre-wrap break-words flex-1">{{ $message->body }}</p>
                <span class="text-[10px] shrink-0 self-end {{ $isOwn ? 'text-primary-400 dark:text-primary-400/60' : 'text-gray-400 dark:text-gray-500' }}">
                    {{ $message->created_at?->format('H:i') }}
                </span>
            </div>
        </div>

        @if($hasReactions)
            @include('filament-chat-bubbles::components.reaction-badges', ['message' => $message, 'groupedReactions' => $groupedReactions, 'isOwn' => $isOwn])
        @endif
    </div>
</div>
