<x-filament-panels::page>
    <div class="smh-releases" data-suitemod-release-notes>
        @foreach ($this->releases() as $release)
            <x-filament::section>
                <x-slot name="heading">{{ $release->title }}</x-slot>
                <x-slot name="description">
                    {{ __('suitemod-filament-guidance::guidance.published', ['date' => $release->publishedOnLabel()]) }}
                </x-slot>
                @if ($release->actionLabel && ($url = $this->actionUrl($release)))
                    <x-slot name="afterHeader">
                        <x-filament::button tag="a" :href="$url" color="gray" size="sm" icon="heroicon-m-arrow-top-right-on-square">
                            {{ $release->actionLabel }}
                        </x-filament::button>
                    </x-slot>
                @endif
                <p>{{ $release->summary }}</p>
                <article class="smh-prose">{!! $release->html() !!}</article>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>
