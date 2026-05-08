@php
    $grid = $this->currentGrid();
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <div
            x-load-js="[@js(\Filament\Support\Facades\FilamentAsset::getScriptSrc('calengrid', package: 'dacoo/calengrid'))]"
            x-data="window.Calengrid.widget({ wire: $wire })"
            data-calendar-editable="{{ data_get($this->getCalendarOptions(), 'editable') ? 'true' : 'false' }}"
            class="grid gap-4"
        >
            <header class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div class="flex min-w-0 items-center gap-3 md:min-w-64">
                    <div class="grid h-14 w-16 shrink-0 justify-items-center overflow-hidden rounded-lg border border-gray-950/10 bg-white leading-none text-gray-500 dark:border-white/10 dark:bg-gray-900" aria-hidden="true">
                        <span class="grid w-full place-items-center bg-gray-50 text-xs font-bold uppercase text-gray-500 dark:bg-gray-800 dark:text-gray-300">{{ $this->toolbarBadgeMonth() }}</span>
                        <strong class="self-center text-xl font-bold text-violet-600 dark:text-violet-400">{{ $this->toolbarBadgeDay() }}</strong>
                    </div>

                    <div class="grid min-w-0 gap-0.5">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <h2 class="text-lg font-bold leading-tight text-gray-950 dark:text-white">{{ $grid['title'] }}</h2>
                            <span class="rounded-md border border-gray-950/10 px-1.5 py-1 text-xs font-semibold leading-none text-gray-600 dark:border-white/10 dark:text-gray-300">{{ $this->toolbarWeekLabel() }}</span>
                        </div>

                        <p class="text-sm font-medium leading-tight text-gray-500 dark:text-gray-300">{{ $this->toolbarRangeLabel() }}</p>
                    </div>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center sm:justify-end">
                    <div class="inline-flex h-9 w-full overflow-hidden rounded-lg border border-gray-950/10 bg-white dark:border-white/10 dark:bg-gray-900 sm:w-auto" aria-label="Calendar navigation">
                        <button
                            type="button"
                            wire:click="previous"
                            class="inline-flex flex-1 items-center justify-center px-3 text-sm font-semibold text-gray-600 hover:bg-gray-950/5 hover:text-gray-800 dark:text-gray-300 dark:hover:bg-white/5 dark:hover:text-white sm:flex-none"
                            aria-label="{{ __('calengrid::calendar.actions.previous') }}"
                        >
                            @svg('heroicon-m-chevron-left', 'h-4 w-4')
                        </button>
                        <button
                            type="button"
                            wire:click="today"
                            class="inline-flex flex-1 items-center justify-center border-s border-gray-950/10 px-3 text-sm font-semibold text-gray-600 hover:bg-gray-950/5 hover:text-gray-800 dark:border-white/10 dark:text-gray-300 dark:hover:bg-white/5 dark:hover:text-white sm:flex-none"
                        >
                            {{ __('calengrid::calendar.actions.today') }}
                        </button>
                        <button
                            type="button"
                            wire:click="next"
                            class="inline-flex flex-1 items-center justify-center border-s border-gray-950/10 px-3 text-sm font-semibold text-gray-600 hover:bg-gray-950/5 hover:text-gray-800 dark:border-white/10 dark:text-gray-300 dark:hover:bg-white/5 dark:hover:text-white sm:flex-none"
                            aria-label="{{ __('calengrid::calendar.actions.next') }}"
                        >
                            @svg('heroicon-m-chevron-right', 'h-4 w-4')
                        </button>
                    </div>

                    <x-filament::input.wrapper class="w-full sm:w-auto">
                        <x-filament::input.select
                            aria-label="Calendar view"
                            wire:model.live="calendarView"
                            wire:change="setView($event.target.value)"
                        >
                            @foreach (\Dacoo\Calengrid\Support\CalendarView::cases() as $view)
                                <option value="{{ $view->value }}">
                                    {{ __("calengrid::calendar.views.{$view->value}") }} view
                                </option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>

                    @if (filled($this->getModel()) && filled($this->getFormSchema()))
                        <x-filament::button
                            wire:click="mountAction('create')"
                            class="w-full sm:w-auto"
                        >
                            {{ __('calengrid::calendar.actions.create') }}
                        </x-filament::button>
                    @endif
                </div>
            </header>

            @switch($this->calendarView)
                @case('week')
                    @include('calengrid::widgets.partials.week', ['grid' => $grid])
                    @break

                @case('day')
                    @include('calengrid::widgets.partials.day', ['grid' => $grid])
                    @break

                @default
                    @include('calengrid::widgets.partials.month', ['grid' => $grid])
            @endswitch
        </div>

        <x-filament-actions::modals />
    </x-filament::section>
</x-filament-widgets::widget>
