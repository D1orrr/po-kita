@props(['url', 'label', 'text' => null])

<div x-data="{ copied: false }" class="space-y-2">
    <flux:input x-ref="link" :value="$url" :aria-label="$label" readonly onclick="this.select()" />
    <div class="flex flex-wrap gap-2">
        <flux:button
            icon="clipboard-document"
            class="h-11!"
            x-on:click="copied = await copyText($refs.link); setTimeout(() => copied = false, 2000)"
        >
            <span x-show="! copied">{{ __('Copy link') }}</span>
            <span x-show="copied" x-cloak>{{ __('Copied') }}</span>
        </flux:button>
        @if ($text !== null)
            <flux:button icon="chat-bubble-oval-left" class="h-11!" :href="'https://wa.me/?text='.rawurlencode($text.' '.$url)" target="_blank" rel="noopener">{{ __('Share on WhatsApp') }}</flux:button>
        @endif
        {{ $slot }}
    </div>
</div>
