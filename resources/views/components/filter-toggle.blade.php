@props([
    'active' => false,
    'label' => 'Filter',
    'defaultOpen' => null,
    'mb' => 'mb-6',
])

@php
    $initialOpen = $defaultOpen !== null ? (bool) $defaultOpen : (bool) $active;
@endphp

<div x-data="{ showFilter: @js($initialOpen) }" {{ $attributes->merge(['class' => $mb]) }}>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <button type="button" @click="showFilter = !showFilter"
            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white border border-slate-200/80 hover:border-slate-300 hover:bg-slate-50/80 text-xs font-semibold text-slate-700 shadow-2xs transition-all duration-200 cursor-pointer">
            <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5 text-indigo-600"></i>
            <span x-text="showFilter ? 'Sembunyikan {{ $label }}' : 'Tampilkan {{ $label }}'"></span>
            @if($active)
                <span class="px-1.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200/80 text-[10px] font-bold">Aktif</span>
            @endif
            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-300 ease-out" :class="showFilter ? 'rotate-180' : ''"></i>
        </button>

        @isset($actions)
            <div class="flex flex-wrap items-center gap-2">
                {{ $actions }}
            </div>
        @endisset
    </div>

    <div class="grid transition-[grid-template-rows,opacity,margin] duration-300 ease-out"
         :class="showFilter ? 'grid-rows-[1fr] opacity-100 mt-3' : 'grid-rows-[0fr] opacity-0 mt-0 pointer-events-none'">
        <div class="overflow-hidden">
            {{ $slot }}
        </div>
    </div>
</div>
