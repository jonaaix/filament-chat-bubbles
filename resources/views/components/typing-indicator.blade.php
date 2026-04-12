@props(['convIdExpr'])

@if(config('filament-chat-bubbles.features.typing_indicators', true))
<div x-show="($store.fcb.typing[{{ $convIdExpr }}] || []).length" class="fcb-typing px-3 py-1 text-xs text-gray-400 dark:text-gray-500">
    <span x-text="($store.fcb.typing[{{ $convIdExpr }}] || []).map(t => t.name.split(' ')[0]).join(', ')"></span> {{ __('typing') }}<span class="fcb-typing-dot">.</span><span class="fcb-typing-dot">.</span><span class="fcb-typing-dot">.</span>
</div>
@endif
