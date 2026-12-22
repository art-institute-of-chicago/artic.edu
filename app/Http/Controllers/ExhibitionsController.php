<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Api\Exhibition;
use App\Models\Hour;
use App\Models\LandingPage;
use App\Repositories\Api\ExhibitionRepository;
use App\Repositories\EventRepository;
use App\Libraries\SchemaOrg\SchemaMapper;
use Carbon\Carbon;

class ExhibitionsController extends FrontController
{
    protected $apiRepository;
    protected $eventRepository;
    protected $repository;

    public const RELATED_EVENTS_PER_PAGE = 3;

    public function __construct(ExhibitionRepository $repository, EventRepository $eventRepository)
    {
        $this->repository = $repository;
        $this->apiRepository = $repository;
        $this->eventRepository = $eventRepository;

        parent::__construct();
    }

    public function index($upcoming = false)
    {
        // NOTE: Naming conventions for the CMS browsers might be counterintuitive (for backwards compatibility).
        //
        // exhibitionsCurrent: Current exhibitions listing. First two are featured.
        // exhibitionsUpcomingListing: Upcoming exhibitions listing. First two are featured.

        $this->seo->setTitle('Exhibitions');
        $this->seo->setDescription("Now on view—explore the Art Institute's current and upcoming exhibits to plan your visit.");

        $page = Page::forType('Exhibitions and Events')->with('apiElements')->first();

        $listed = $upcoming ? $page->present()->upcomingListedExhibitions() : $page->present()->currentListedExhibitions();

        // TEMP_TIPSY_EXHIBITION: prepend the Tipsy page ahead of the API exhibitions
        $tipsy = LandingPage::tipsyExhibition($upcoming ? 'upcoming' : 'current');

        if ($tipsy) {
            $listed->prepend($tipsy);
        }

        $featured = $listed->take(2);
        $collection = $listed->skip(2);

        $events = $this->eventRepository->getEventsFiltered(Carbon::now(), null, null, null, null, null, 3, 1);
        $eventsByDay = $this->eventRepository->groupByDate($events);

        return view('site.exhibitions', [
            'page' => $page,
            'collection' => $collection,
            'eventsByDay' => $eventsByDay,
            'events' => $events,
            'upcoming' => $upcoming,
            'featured' => $featured,
            'primaryNavCurrent' => 'exhibitions_and_events',
            'hour' => Hour::today()->first(),
        ]);
    }

    public function upcoming()
    {
        return $this->index(true);
    }

    protected function show($id, $slug = null)
    {
        $item = Exhibition::query()
            ->with(['apiElements'])
            ->include(['sites'])
            ->findOrFail((int) $id);

        // If the exhibition has not started or not ended, check if its augmented model is published before showing
        // WEB-2499: If the start and end dates are not set, err on the side of publishing the exhibition
        // WEB-1796: Consider adding a global `getPublishedAttribute` method that checks preview mode status?
        if (!config('aic.is_preview_mode') && !$item->published && ((isset($item->dateStart) && Carbon::now()->isBefore($item->dateStart)) || (isset($item->dateEnd) && Carbon::now()->isBefore($item->dateEnd)))) {
            abort(404);
        }

        $canonicalPath = route('exhibitions.show', ['id' => $item->id, 'slug' => $item->titleSlug]);

        if ($canonicalRedirect = $this->getCanonicalRedirect($canonicalPath)) {
            return $canonicalRedirect;
        }

        $this->seo->setTitle($item->meta_title ?: $item->title);
        $this->seo->setDescription($item->seo_description);
        $this->seo->setImage($item->imageFront('hero'));

        $collection = $this->eventRepository->getRelatedEvents($item, self::RELATED_EVENTS_PER_PAGE);
        $relatedEventsByDay = $this->eventRepository->groupByDate($collection);

        $this->addJsonLd($item);
        $this->addBreadcrumbs([
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Exhibitions', 'url' => route('exhibitions')],
            ['label' => $item->title],
        ]);

        return view('site.exhibitionDetail', [
            'autoRelated' => $this->getAutoRelated($item),
            'featuredRelated' => $this->getFeatureRelated($item),
            'item' => $item,
            'contrastHeader' => $item->present()->contrastHeader,
            'relatedEventsByDay' => $relatedEventsByDay,
            'canonicalUrl' => $canonicalPath,
            'pageMetaData' => $this->getPageMetaData($item),
        ]);
    }

    public function loadMoreRelatedEvents($idSlug)
    {
        $item = $this->apiRepository->getById((int) $idSlug);
        $collection = $this->eventRepository->getRelatedEvents($item, self::RELATED_EVENTS_PER_PAGE, request('page'));
        $relatedEventsByDay = $this->eventRepository->groupByDate($collection);

        $view['html'] = view('site.exhibitions_load_more', [
            'items' => $relatedEventsByDay,
        ])->render();

        if ($collection->hasMorePages()) {
            $view['page'] = request('page');
        }

        return $view;
    }

    public function waitTime($id, $slug = null, $variation = null)
    {
        $item = $this->repository->getById((int) $id);

        $view['html'] = view('site.shared._waitTime', [
            'item' => $item,
            'variation' => $variation,
        ])->render();

        return $view;
    }

    protected function setPageMetaData($item)
    {
        return [
            'type' => 'exhibition',
            'start-date' => ($startAt = $item->present()->startAt())
                ? $startAt->toDateString()
                : null,
            'end-date' => ($endAt = $item->present()->endAt())
                ? $endAt->toDateString()
                : null,
            'location' => $item->exhibition_location
                ?: $item->gallery_title,
        ];
    }

    /**
     * The schema.org definition for the given model.
     *
     * Shared defaults (e.g. inLanguage) come from the parent; page-specific
     * properties defined here are merged over them.
     *
     * @param mixed $model The model to map.
     *
     * @return array<string, mixed>
     */
    protected function jsonLdDefinition(mixed $model): array
    {
        return array_merge(
            parent::jsonLdDefinition($model),
            [
                '@type' => 'ExhibitionEvent',
                'inLanguage' => SchemaMapper::inLanguage(),
                'startDate' => SchemaMapper::date('date_start'),
                'endDate' => SchemaMapper::date('date_end'),
                'eventStatus' => SchemaMapper::literal('https://schema.org/EventScheduled'),
                'eventAttendanceMode' => SchemaMapper::literal('https://schema.org/OfflineEventAttendanceMode'),
                'url' => SchemaMapper::canonical('exhibitions.show', 'titleSlug'),
                'organizer' => SchemaMapper::orgRef(),
                'location' => static function ($m, $mapper) {
                    try {
                        $gallery = $m->gallery_title ?? null;
                    } catch (\Throwable $e) {
                        $gallery = null;
                    }

                    if (empty($gallery)) {
                        return null;
                    }

                    return [
                        '@type' => 'Place',
                        'name' => $gallery,
                        'containedInPlace' => [
                            '@type' => 'Place',
                            '@id' => SchemaMapper::ORGANIZATION_ID,
                            'name' => 'Art Institute of Chicago',
                            'address' => $mapper->museumAddress(),
                        ],
                    ];
                },
            ]
        );
    }
}
