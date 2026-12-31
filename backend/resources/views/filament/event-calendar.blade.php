<x-filament-panels::page>
    <style>
        .kal-kopf { display: flex; align-items: center; gap: 1rem; }
        .kal-kopf h2 { flex: 1; font-size: 1.25rem; font-weight: 600; }
        .kal { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 1px; background: #8884; border: 1px solid #8884; }
        .kal > div { background: var(--kal-bg, #fff); padding: .4rem; min-height: 6rem; }
        .dark .kal > div { --kal-bg: #18181b; }
        .kal > .kal-tag { min-height: 0; font-weight: 600; font-size: .8rem; }
        .kal .aussen { opacity: .45; }
        .kal .heute .kal-nr { color: #fff; background: #810102; border-radius: 99px; padding: .1rem .45rem; }
        .kal .termin { display: block; margin-top: .25rem; padding: .15rem .35rem; border-radius: .25rem; background: #810102; color: #fff; font-size: .75rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .kal .vorbei { opacity: .5; }
    </style>
    <div class="kal-kopf">
        <h2>{{ $label }}</h2>
        <x-filament::button color="gray" wire:click="shift(-1)">Zurück</x-filament::button>
        <x-filament::button color="gray" wire:click="shift(1)">Weiter</x-filament::button>
    </div>
    <div class="kal">
        @foreach (['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'] as $name)
            <div class="kal-tag">{{ $name }}</div>
        @endforeach
        @foreach ($days as $day)
            <div @class(['aussen' => ! $day['inMonth'], 'heute' => $day['date']->isToday()])>
                <a class="kal-nr" title="Termin anlegen"
                   href="{{ \App\Filament\Resources\EventResource::getUrl('create', ['date' => $day['date']->toDateString()]) }}">{{ $day['date']->day }}</a>
                @foreach ($day['events'] as $event)
                    <a @class(['termin', 'vorbei' => $event->isPast()]) title="{{ $event->name }}"
                       href="{{ \App\Filament\Resources\EventResource::getUrl('edit', ['record' => $event]) }}">{{ $event->name }}</a>
                @endforeach
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
