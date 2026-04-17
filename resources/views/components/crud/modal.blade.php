@props([
    'heading',
    'subheading' => null,
])

<flux:modal {{ $attributes->class('max-w-xl') }} focusable>
    <div class="space-y-6">
        <div class="space-y-2">
            <flux:heading size="lg">{{ $heading }}</flux:heading>

            @if ($subheading)
                <flux:text>{{ $subheading }}</flux:text>
            @endif
        </div>

        {{ $slot }}
    </div>
</flux:modal>
