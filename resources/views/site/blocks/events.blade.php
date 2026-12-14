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

    $variation = $block->input('variation');
    $isRows = $variation === 'rows';
    $perPage = $isRows ? (int) ($block->input('count') ?: 4) : 4;

    $eventsRepository = new EventRepository(new Event);

    $events = $eventsRepository->getEventsFiltered(
        $dateStart,
        $dateEnd,
        null,
        $block->input('type'),
        $block->input('audience'),
        $block->input('program'),
        $perPage,
        $isRows ? 1 : null,
        false,
        function (&$query) {
            $query->getQuery()->orders = null;
            $query->orderBy('event_metas.date', 'ASC');
        }
    );

    if ($isRows) {
        $eventsByDay = $eventsRepository->groupByDate($events->getCollection());
    } else {
        $items = $events->map(function($event) use ($block) {
            $href = $event->occurrence_url;
            $gtmEvent = UrlHelpers::lastUrlSegment($href);

            return [
                'title' => $event->title_display ?? $event->title,
                'dateDisplay' => $event->present()->formattedBlockDate(),
                'href' => $href,
                'gtmAttributes' => 'data-gtm-event="' . $gtmEvent . '" data-gtm-event-category="mag-content-' . $block->position . '"',
            ];
        });
    }
@endphp

@if ($isRows)
    @if (!empty($eventsByDay) && $eventsByDay->count() > 0)
        <div class="o-blocks__block">
            @foreach ($eventsByDay as $date => $dayEvents)
                @component('components.molecules._m-date-listing')
                    @slot('tag', 'div')
                    @slot('date', $date)
                    @slot('events', $dayEvents)
                    @slot('variation', 'm-date-listing--block')
                    @slot('imageSettings', array(
                        'fit' => 'crop',
                        'ratio' => '16:9',
                        'srcset' => ImageHelpers::SRCSET_WIDTHS_SMALL,
                        'sizes' => ImageHelpers::aic_imageSizes(array(
                              'xsmall' => '58',
                              'small' => '13',
                              'medium' => '13',
                              'large' => '13',
                              'xlarge' => '13',
                        )),
                    ))
                @endcomponent
            @endforeach
        </div>
    @endif
@else
    @if ($items && $items->count() > 0)
        @component('components.molecules._m-listing----publication-happenings')
            @slot('variation', 'm-listing--publication-happenings--events m-listing--magazine')
            @slot('title', $block->input('title') ?? null)
            @slot('btnText', 'See all events')
            @slot('btnHref', route('events'))
            @slot('items', $items)
            @slot('gtmAttributes', 'data-gtm-event="events" data-gtm-event-category="mag-content-' . $block->position . '"')
        @endcomponent
    @endif
@endif
