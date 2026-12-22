<form method="POST" action="{{ route('locale.update') }}" {{ $attributes->class('inline-flex rounded-lg border border-zinc-200 bg-white p-0.5 text-sm dark:border-zinc-700 dark:bg-zinc-800') }} role="group" aria-label="{{ __('Language') }}">
    @csrf
    @foreach (config('app.locales') as $code => $name)
        <button
            name="locale"
            value="{{ $code }}"
            lang="{{ $code }}"
            aria-label="{{ $name }}"
            aria-pressed="{{ app()->getLocale() === $code ? 'true' : 'false' }}"
            @class([
                'inline-flex min-h-10 min-w-11 cursor-pointer items-center justify-center rounded-md px-2 font-medium uppercase',
                'bg-zinc-800 text-white dark:bg-white dark:text-zinc-900' => app()->getLocale() === $code,
                'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white' => app()->getLocale() !== $code,
            ])
        >{{ $code }}</button>
    @endforeach
</form>
