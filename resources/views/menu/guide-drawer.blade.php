@php
    use Filament\Support\Facades\FilamentAsset;
    use OpenSuiteMod\FilamentGuidance\FilamentGuidanceServiceProvider;

    $package = FilamentGuidanceServiceProvider::ASSET_PACKAGE;
    $tourLabels = __('suitemod-filament-guidance::guidance.tour');
    $tourLabels['hints'] = __('suitemod-filament-guidance::guidance.hints');
    $tourLabels['highlight'] = [
        'doneBtnText' => __('suitemod-filament-guidance::guidance.back_to_help'),
        'closeBtnLabel' => __('suitemod-filament-guidance::guidance.close'),
    ];
@endphp
<div
    x-load
    x-load-src="{{ FilamentAsset::getAlpineComponentSrc('guidance-panel', $package) }}"
    x-data="guidancePanel(@js(FilamentAsset::getScriptSrc('driver', $package)), @js($tourLabels), @js($tourScope), @js($pageRoute))"
    x-on:guide-opened="showGuide($event.detail)"
    x-on:keydown.escape.window.capture="endTour($event)"
    x-on:keydown.enter.window.capture="preventImplicitSubmit($event)"
    x-on:livewire:navigating.document="dismiss()"
>
    <x-filament::link tag="button" type="button" wire:click="open" wire:loading.attr="disabled"
        icon="heroicon-o-question-mark-circle" color="gray" aria-haspopup="dialog"
        class="smh-trigger" :aria-label="$label" :tooltip="$label">
        {{ __('suitemod-filament-guidance::guidance.trigger') }}
    </x-filament::link>

    <button type="button" x-cloak x-show="collapsed" wire:click="open" class="smh-restore"
        aria-label="{{ __('suitemod-filament-guidance::guidance.restore') }}" aria-haspopup="dialog">
        <x-filament::icon icon="heroicon-o-question-mark-circle" />
        {{ __('suitemod-filament-guidance::guidance.trigger') }}
    </button>

    <template x-ref="resume">
        <div class="smh-resume">
            <button type="button" class="smh-continue">
                <span class="smh-progress" aria-hidden="true">
                    <svg viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="3">
                        <circle cx="18" cy="18" r="16" opacity=".2" />
                        <circle cx="18" cy="18" r="16" pathLength="100" transform="rotate(-90 18 18)" />
                    </svg>
                    <x-filament::icon icon="heroicon-m-play" />
                </span>
                <span>{{ __('suitemod-filament-guidance::guidance.resume') }}<small></small></span>
            </button>
            <button type="button" class="smh-dismiss" aria-label="{{ __('suitemod-filament-guidance::guidance.dismiss') }}">
                <x-filament::icon icon="heroicon-m-x-mark" />
            </button>
        </div>
    </template>

    <dialog wire:ignore.self x-ref="panel" class="smh-panel" aria-labelledby="guide-{{ $this->getId() }}"
        x-on:keydown.escape.prevent.stop="dismiss()" x-on:cancel.prevent="dismiss()">
        <header>
            <h2 id="guide-{{ $this->getId() }}">{{ $article?->title ?? __('suitemod-filament-guidance::guidance.help') }}</h2>
            <x-filament::icon-button icon="heroicon-o-minus" color="gray" x-on:click="minimize()"
                :label="__('suitemod-filament-guidance::guidance.collapse')" />
            <x-filament::icon-button icon="heroicon-o-x-mark" color="gray" x-on:click="dismiss()"
                :label="__('suitemod-filament-guidance::guidance.close')" />
        </header>
        @if ($article)
            <div class="smh-panel-body">
                @if ($hasSteps)
                    <section x-cloak x-show="steps.length" class="smh-tools" x-load-css="[@js(FilamentAsset::getStyleHref('driver', $package))]">
                        <x-filament::button icon="heroicon-m-play" wire:click="open(null, true)" wire:loading.attr="disabled">
                            {{ __('suitemod-filament-guidance::guidance.start') }}
                        </x-filament::button>
                        <p x-show="requiresInput">{{ __('suitemod-filament-guidance::guidance.input_notice') }}</p>
                        <h3>{{ __('suitemod-filament-guidance::guidance.on_page') }}</h3>
                        <template x-for="step in steps" :key="step.target">
                            <button type="button" x-bind:data-highlight="step.target" x-on:click="$wire.open(step.target)">
                                <x-filament::icon icon="heroicon-o-viewfinder-circle" />
                                <span x-text="step.title"></span>
                            </button>
                        </template>
                    </section>
                @endif
                <p role="status" x-cloak x-show="failed">{{ __('suitemod-filament-guidance::guidance.failed') }}</p>
                <article class="smh-prose" x-init="linkGuides($el, @js(\OpenSuiteMod\FilamentGuidance\Pages\HelpCenter::getUrl()))">{!! $article->html() !!}</article>
            </div>
            <footer>
                <x-filament::link
                    :href="\OpenSuiteMod\FilamentGuidance\Pages\HelpCenter::getUrl(['guide' => $slug])"
                    target="_blank" rel="noopener" icon="heroicon-m-arrow-top-right-on-square">
                    {{ __('suitemod-filament-guidance::guidance.read') }}
                </x-filament::link>
            </footer>
        @else
            <p class="smh-panel-body">{{ __('suitemod-filament-guidance::guidance.unavailable') }}</p>
        @endif
    </dialog>
</div>
