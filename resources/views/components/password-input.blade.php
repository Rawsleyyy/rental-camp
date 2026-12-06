@props(['disabled' => false, 'wrapperClass' => 'mt-1.5'])

<div x-data="{ show: false }" class="relative {{ $wrapperClass }} w-full">
    <input
        @disabled($disabled)
        :type="show ? 'text' : 'password'"
        {{ $attributes->merge(['class' => 'block w-full border-canvas-border bg-canvas-warm/70 text-ink placeholder:text-ink-muted/60 focus:bg-white focus:border-meadow-500 focus:ring-meadow-500 rounded-xl shadow-sm text-sm py-2.5 pl-3.5 pr-11 transition']) }}
    >
    <button
        type="button"
        @click="show = !show"
        :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'"
        :title="show ? 'Sembunyikan password' : 'Tampilkan password'"
        class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-ink-muted hover:text-meadow-600 focus:outline-none transition"
    >
        <!-- Eye (Show) -->
        <svg x-show="!show" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
        </svg>
        <!-- Eye Off (Hide) -->
        <svg x-show="show" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
        </svg>
    </button>
</div>
