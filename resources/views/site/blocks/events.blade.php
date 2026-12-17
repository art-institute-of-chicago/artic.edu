@php
    use App\Repositories\EventRepository;
    use App\Models\Event;
    use Carbon\Carbon;

    $now = Carbon::now();
    $dateStart = $block->input('date_start') ? Carbon::parse($block->input('date_start')) : $now;
    $dateEnd = $block->input('date_end') ? Carbon::parse($block->input('date_end')) : Carbon::tomorrow()->addMonths(6);

    if ($dateStart->lt($now)) {
        $dateStart = $now;
    }

    $blockable = $block->blockable;
    $limit = ($blockable instanceof \App\Models\LandingPage && $blockable->type === \App\Models\LandingPage::TIPSY) ? 2 : 4;

    $repository = new EventRepository(new Event);

    $events = $repository->getEventsFiltered(
        $dateStart,
        $dateEnd,
        null,
        $block->input('type'),
        $block->input('audience'),
        $block->input('program'),
        $limit,
        null,
        false,
        function (&$query) {
            $query->getQuery()->orders = null;
            $query->orderBy('event_metas.date', 'ASC');
        }
    );

    $eventsByDay = $repository->groupByDate($events);
@endphp

@if ($eventsByDay && $eventsByDay->count() > 0)
    @if ($block->input('title'))
        @component('components.molecules._m-title-bar')
            {!! $block->input('title') !!}
        @endcomponent
    @endif
    @component('components.organisms._o-row-listing')
        @slot('id', 'eventsList')

        @component('site.events._items')
            @slot('eventsByDay', $eventsByDay)
            @slot('ongoing', null)
            @slot('variation', 'm-date-listing--block')
        @endcomponent
    @endcomponent
@endif
