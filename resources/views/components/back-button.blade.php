@props([
    'href' => route('home'),
    'label' => 'Kembali',
])

<a href="{{ $href }}"
   {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 px-5 py-2 rounded-full text-sm font-bold bg-gofood-green hover:bg-gofood-green-dark text-white shadow-xs transition shrink-0']) }}>
    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
    </svg>
    <span>{{ $label }}</span>
</a>
