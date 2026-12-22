@props(['name', 'label', 'description', 'accept'])

{{-- Every upload is limited to 2 MB. Checked here too, because the server answers a much larger file with a bare error page. --}}
{{-- A native input: Flux's file input hides its label from screen readers and is 40px tall. --}}
<div class="min-w-0 flex-1 space-y-2">
    <label for="{{ $name }}" class="block text-sm font-medium text-zinc-800 dark:text-white">{{ $label }}</label>
    <flux:text id="{{ $name }}-help">{{ $description }}</flux:text>
    <input
        id="{{ $name }}"
        type="file"
        x-data
        x-on:change="$el.setCustomValidity($el.files[0]?.size > 2 * 1024 * 1024 ? @js(__('The file is larger than 2 MB.')) : ''); $el.reportValidity()"
        name="{{ $name }}"
        accept="{{ $accept }}"
        aria-describedby="{{ $name }}-help"
        {{ $attributes->class('block w-full rounded-lg text-sm text-zinc-500 file:me-3 file:h-11 file:cursor-pointer file:rounded-lg file:border file:border-zinc-200 file:bg-white file:px-4 file:font-medium file:text-zinc-800 hover:file:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-800 dark:text-zinc-400 dark:file:border-zinc-600 dark:file:bg-zinc-700 dark:file:text-white dark:hover:file:bg-zinc-600 dark:focus-visible:outline-white') }}
    >
    <flux:error :name="$name" />
</div>
