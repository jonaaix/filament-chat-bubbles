@props(['membersExpr', 'size' => 36])
@php $inner = round($size * 0.65); @endphp

<div class="relative shrink-0" style="width: {{ $size }}px; height: {{ $size }}px;">
    <template x-for="(m, mi) in ({{ $membersExpr }} || []).slice(0, 2)" :key="mi">
        <span class="absolute rounded-full ring-2 ring-white dark:ring-gray-900" :class="mi === 0 ? 'top-0 left-0' : 'bottom-0 right-0'" :style="'width:{{ $inner }}px;height:{{ $inner }}px;z-index:' + (2-mi)">
            <template x-if="m.avatar"><img :src="m.avatar" class="rounded-full object-cover" style="width:{{ $inner }}px;height:{{ $inner }}px;" /></template>
            <template x-if="!m.avatar"><span class="inline-flex items-center justify-center rounded-full bg-primary-100 text-primary-700 font-semibold dark:bg-primary-900 dark:text-primary-400" style="width:{{ $inner }}px;height:{{ $inner }}px;font-size:{{ round($inner * 0.36) }}px;" x-text="m.initials"></span></template>
        </span>
    </template>
</div>
