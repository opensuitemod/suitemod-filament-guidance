<x-filament-panels::page>
    <div class="smh-layout" data-suitemod-help-center>
        <aside class="smh-sidebar">
            <div class="smh-search" role="search">
                <label for="documentation-search">{{ __('suitemod-filament-guidance::guidance.search') }}</label>
                <input id="documentation-search" wire:model.live.debounce.300ms="search" type="search" maxlength="160" placeholder="{{ __('suitemod-filament-guidance::guidance.placeholder') }}">
            </div>

            @forelse ($categories as $category => $guides)
                <section class="smh-category">
                    <h2>{{ $category }}</h2>
                    <nav aria-label="{{ __('suitemod-filament-guidance::guidance.guides', ['category' => $category]) }}">
                        @foreach ($guides as $availableGuide)
                            <a
                                href="{{ \OpenSuiteMod\FilamentGuidance\Pages\HelpCenter::getUrl(['guide' => $availableGuide->slug, 'search' => $search !== '' ? $search : null]) }}#guide-content"
                                @if ($article?->slug === $availableGuide->slug) aria-current="page" @endif
                                @class(['is-active' => $article?->slug === $availableGuide->slug])
                            >
                                <strong>{{ $availableGuide->title }}</strong>
                                <span>{{ $availableGuide->summary }}</span>
                            </a>
                        @endforeach
                    </nav>
                </section>
            @empty
                <div class="smh-empty" role="status">{{ __('suitemod-filament-guidance::guidance.empty', ['search' => $search]) }}</div>
            @endforelse
        </aside>

        <section class="smh-content" id="guide-content">
            @if ($article)
                <header class="smh-header">
                    <div>
                        <h2 aria-live="polite">{{ $article->title }}</h2>
                        <span>{{ $article->summary }}</span>
                    </div>
                    @if ($url = $this->actionUrl($article))
                        <a class="smh-open-action" href="{{ $url }}">{{ $article->actionLabel }}</a>
                    @endif
                </header>

                @if ($article->audiences || $article->updatedOn)
                    <div class="smh-audiences">
                        @if ($article->audiences)
                            <span>{{ implode(', ', $article->audiences) }}</span>
                        @endif
                        @if ($article->updatedOn)
                            <span>{{ __('suitemod-filament-guidance::guidance.updated', ['date' => $article->updatedOnLabel()]) }}</span>
                        @endif
                    </div>
                @endif

                <article class="smh-prose">{!! $article->html() !!}</article>

                @if ($article->checklist !== [])
                    <section
                        class="smh-checklist"
                        wire:key="{{ $progressKey }}"
                        x-data="{
                            checked: [],
                            saved: true,
                            init() {
                                try {
                                    const stored = JSON.parse(localStorage.getItem(@js($progressKey)) || '[]')
                                    if (Array.isArray(stored)) {
                                        this.checked = [...new Set(stored.filter(i => Number.isInteger(i) && i >= 0 && i < {{ count($article->checklist) }}))]
                                    }
                                } catch { this.saved = false }
                            },
                            toggle(index) {
                                this.checked = this.checked.includes(index)
                                    ? this.checked.filter(item => item !== index)
                                    : [...this.checked, index];
                                try {
                                    localStorage.setItem(@js($progressKey), JSON.stringify(this.checked))
                                    this.saved = true
                                } catch { this.saved = false }
                            },
                        }"
                    >
                        <div class="smh-checklist-heading">
                            <div>
                                <h2>{{ __('suitemod-filament-guidance::guidance.checklist') }}</h2>
                                <p x-show="saved">{{ __('suitemod-filament-guidance::guidance.progress') }}</p>
                                <p x-cloak x-show="!saved">{{ __('suitemod-filament-guidance::guidance.storage') }}</p>
                            </div>
                            <span x-text="`${checked.length}/{{ count($article->checklist) }}`"></span>
                        </div>
                        @foreach (array_values($article->checklist) as $index => $step)
                            <label>
                                <input type="checkbox" :checked="checked.includes({{ $index }})" @change="toggle({{ $index }})">
                                <span>{{ $step }}</span>
                            </label>
                        @endforeach
                    </section>
                @endif
            @elseif (trim($search) !== '')
                <button class="smh-open-action" type="button" wire:click="$set('search', '')">{{ __('suitemod-filament-guidance::guidance.clear') }}</button>
            @else
                <div class="smh-empty" role="status">{{ __('suitemod-filament-guidance::guidance.unavailable') }}
                    <a href="{{ \OpenSuiteMod\FilamentGuidance\Pages\HelpCenter::getUrl() }}">{{ __('suitemod-filament-guidance::guidance.open') }}</a>
                </div>
            @endif
        </section>
    </div>
</x-filament-panels::page>
