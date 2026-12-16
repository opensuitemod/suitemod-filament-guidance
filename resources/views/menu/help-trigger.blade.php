@if ($slug !== null)
    @livewire('suitemod-guide-drawer', ['slug' => $slug, 'label' => $label], key('guidance-'.$slug))
@else
    <x-filament::link :href="$url" icon="heroicon-o-question-mark-circle" color="gray"
        class="smh-trigger" :aria-label="$label" :tooltip="$label">
        {{ __('suitemod-filament-guidance::guidance.trigger') }}
    </x-filament::link>
@endif
