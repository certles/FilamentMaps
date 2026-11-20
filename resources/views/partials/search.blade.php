{{-- Expects $id. Alpine scope: searchMixin(). --}}
<div class="fi-maps-search" x-on:click.outside="closeSearch()">
    <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
        <x-filament::input
            type="search"
            autocomplete="off"
            role="combobox"
            aria-autocomplete="list"
            :aria-controls="$id . '-search-results'"
            x-bind:aria-expanded="isSearchOpen ? 'true' : 'false'"
            x-bind:aria-activedescendant="activeIndex >= 0 ? '{{ $id }}-search-result-' + activeIndex : null"
            :placeholder="__('filament-maps::maps.search_placeholder')"
            :aria-label="__('filament-maps::maps.search_placeholder')"
            x-model="query"
            x-on:input="onQueryInput()"
            x-on:focus="results.length && (isSearchOpen = true)"
            x-on:keydown.down.prevent="moveActive(1)"
            x-on:keydown.up.prevent="moveActive(-1)"
            x-on:keydown.enter.prevent="chooseActive()"
            x-on:keydown.escape="closeSearch()"
        />
    </x-filament::input.wrapper>

    <ul
        x-show="isSearchOpen"
        x-cloak
        id="{{ $id }}-search-results"
        role="listbox"
        class="fi-maps-search-results"
    >
        <template x-for="(result, index) in results" x-bind:key="index + result.label">
            <li
                role="option"
                class="fi-maps-search-result"
                x-bind:id="'{{ $id }}-search-result-' + index"
                x-bind:aria-selected="index === activeIndex ? 'true' : 'false'"
                x-bind:class="{ 'fi-active': index === activeIndex }"
                x-on:mousedown.prevent="chooseResult(result)"
                x-on:mouseenter="activeIndex = index"
                x-text="result.label"
            ></li>
        </template>

        <li x-show="searchStatus === 'loading'" class="fi-maps-search-status" role="status">
            {{ __('filament-maps::maps.searching') }}
        </li>
        <li x-show="searchStatus === 'done' && results.length === 0" class="fi-maps-search-status" role="status">
            {{ __('filament-maps::maps.no_results') }}
        </li>
        <li x-show="searchStatus === 'rate_limited'" class="fi-maps-search-status" role="status">
            {{ __('filament-maps::maps.rate_limited') }}
        </li>
        <li x-show="searchStatus === 'unavailable'" class="fi-maps-search-status" role="status">
            {{ __('filament-maps::maps.unavailable') }}
        </li>
    </ul>
</div>
