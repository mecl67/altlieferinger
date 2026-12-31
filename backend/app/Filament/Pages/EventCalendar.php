<?php

namespace App\Filament\Pages;

use App\Models\Event;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use UnitEnum;

/** Monatskalender: Tag anklicken legt einen Termin an, Termin anklicken bearbeitet ihn. */
class EventCalendar extends Page
{
    protected string $view = 'filament.event-calendar';

    protected static ?string $title = 'Kalender';

    protected static ?string $slug = 'kalender';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string|UnitEnum|null $navigationGroup = 'Inhalte';

    protected static ?int $navigationSort = 2;

    public string $month = '';

    public function mount(): void
    {
        $this->month = now()->format('Y-m');
    }

    public function shift(int $months): void
    {
        $this->month = $this->start()->addMonthsNoOverflow(max(-12, min(12, $months)))->format('Y-m');
    }

    private function start(): Carbon
    {
        $valid = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month);

        return Carbon::parse(($valid ? $this->month : now()->format('Y-m')).'-01');
    }

    protected function getViewData(): array
    {
        $start = $this->start();
        $from = $start->copy()->startOfWeek(Carbon::MONDAY);
        $to = $start->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $events = Event::where('starts_at', '<=', $to)
            ->where(fn ($q) => $q->where('starts_at', '>=', $from)->orWhere('ends_at', '>=', $from))
            ->orderBy('starts_at')->get();

        $days = [];
        for ($day = $from->copy(); $day <= $to; $day->addDay()) {
            $days[] = ['date' => $day->copy(), 'inMonth' => $day->month === $start->month,
                'events' => $events->filter(fn (Event $e) => $e->starts_at->copy()->startOfDay() <= $day
                    && ($e->ends_at ?? $e->starts_at)->copy()->endOfDay() >= $day)];
        }

        return ['days' => $days, 'label' => $start->translatedFormat('F Y')];
    }
}
