<?php

namespace App\Http\Controllers;

use App\Helpers\BlockHelpers;
use App\Helpers\ImageHelpers;
use App\Models\Admission;
use App\Models\CatalogCategory;
use App\Models\DigitalPublication;
use App\Models\Hour;
use App\Models\Lightbox;
use App\Models\LandingPage;
use App\Models\PrintedPublication;
use App\Models\ResourceCategory;
use App\Repositories\LandingPageRepository;
use App\Libraries\SchemaOrg\SchemaMapper;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\View;

class LandingPagesController extends FrontController
{
    protected $landingPageRepository;

    public function __construct(LandingPageRepository $landingPageRepository)
    {
        $this->landingPageRepository = $landingPageRepository;

        parent::__construct();
    }

    public function slugHome()
    {
        return $this->slug('home');
    }

    public function slug($slug = null)
    {
        $path = trim((string) ($slug ?? 'home'), '/');
        $segment = collect(explode('/', $path))->last() ?: 'home';

        $item = $this->findPublishedByPath($path)
            ?? $this->landingPageRepository->published()->forSlug($segment)->firstOrFail();

        return $this->show($item->id, $path);
    }

    /**
     * Resolve a published landing page from a full URL path, e.g. "about/visit".
     * The last segment locates candidates; the full path must match exactly so
     * nested and flat pages are not confused with one another.
     */
    public function findPublishedByPath(?string $path): ?LandingPage
    {
        $path = trim((string) $path, '/');

        if ($path === '') {
            return null;
        }

        $segment = collect(explode('/', $path))->last();

        return $this->landingPageRepository->published()->forSlug($segment)->get()
            ->first(function ($page) use ($path) {
                return trim((string) $page->url, '/') === $path;
            });
    }

    public function show($id, $slug = null)
    {
        $item = $this->landingPageRepository->published()->findOrFail((int) $id);
        if (!$item->getSlug() || $item->getSlug() == 'home') {
            $canonicalPath = route('home');
        } else {
            $canonicalPath = route('pages.slug', ['slug' => trim((string) $item->url, '/')]);
        }
        if ($canonicalRedirect = $this->getCanonicalRedirect($canonicalPath)) {
            return $canonicalRedirect;
        }

        if (!$item->is_published) {
            $this->seo->nofollow = true;
            $this->seo->noindex = true;
        }

        $types = collect(LandingPage::TYPES);
        switch ($item->type_id) {
            case $types->search('Home'):
                $this->seo->setTitle($item->meta_title ?: $item->title ?: "Downtown Chicago's #1 Museum");
                $this->seo->setDescription($item->meta_description ?: "Located downtown by Millennium Park, this top art museum is TripAdvisor's #1 Chicago attraction—a must when visiting the city.");
                break;

            case $types->search('Visit'):
                $this->seo->setTitle($item->meta_title ?: $item->title ?: 'Visit a Chicago Landmark');
                $this->seo->setDescription($item->meta_description ?: 'Looking for things to do in Downtown Chicago? Plan your visit, find admission pricing, hours, directions, parking & more!');
                $this->seo->setImage($item->imageFront('hero') ?? $item->imageFront('visit_mobile'));
                break;

            case $types->search('My Museum Tour'):
                $this->seo->setTitle($item->meta_title ?: $item->title);
                $this->seo->setDescription($item->meta_description);
                $this->seo->setImage($item->imageFront('header_my_museum_tour_header_image') ?? $item->imageFront('header_my_museum_tour_header_image_mobile'));
                break;

            default:
                $this->seo->setTitle($item->meta_title ?: $item->title);
                $this->seo->setDescription($item->meta_description);
                $this->seo->setImage($item->imageFront('hero') ?? $item->imageFront('mobile_hero') ?? $item->imageFront('listing_image'));

                if (request('search')) {
                    $this->seo->nofollow = true;
                    $this->seo->noindex = true;
                }

                break;
        }

        View::share('landingPageType', Str::slug($item->type)); // This helps render conditional fields for LP types in all components :)

        // Every landing page emits its own WebPage entity. Home and Visit pages
        // describe the museum itself, so their WebPage references the global
        // Museum/Organization entity as mainEntity (see jsonLdDefinition). The
        // Museum entity itself is already part of the global @graph on every
        // page, so it must not be pushed a second time here.
        $this->addJsonLd($item);

        return view('site.landingPageDetail', $this->viewData($item));
    }

    public function viewData($item)
    {
        $types = collect(LandingPage::TYPES);

        $admission = new Admission();

        $feeTitles = $admission->present()->feeTitles();
        $feePrices = $admission->present()->feePrices();

        // Visit
        if ($video_url = $item->file('video', 'en')) {
            $headerImage = $item->imageFront('mobile_hero');

            $poster_url = $headerImage['src'] ?? '';
            $video = [
                'src' => $video_url,
                'poster' => $poster_url,
                'fallbackImage' => $headerImage,
            ];

            $headerMedia = [
                'type' => 'video',
                'size' => 'hero',
                'media' => $video,
                'hideCaption' => true,
                'style' => $item->header_variation,
                'ctaTitle' => $item->header_cta_title,
                'ctaDescription' => $item->header_cta_description,
                'ctaButtonLabel' => $item->header_cta_button_label,
                'ctaButtonLink' => $item->header_cta_button_link
            ];
        } else {
            $headerMedia = [
                'type' => 'image',
                'size' => 'hero',
                'media' => null,
                'hero' => $item->imageFront('hero'),
                'mobile_hero' => $item->imageFront('mobile_hero'),
                'hideCaption' => true,
                'style' => $item->header_variation,
                'ctaTitle' => $item->header_cta_title,
                'ctaDescription' => $item->header_cta_description,
                'ctaButtonLabel' => $item->header_cta_button_label,
                'ctaButtonLink' => $item->header_cta_button_link
            ];
        }

        $hourType = $item->type == 'RLC' ? collect(Hour::$types)->search('RLC') : 0;
        $hours = [
            'hide_hours' => $item->hide_hours,
            'media' => [
                'type' => 'image',
                'size' => 's',
                'media' => $item->imageFront('visit_featured_hour'),
                'caption' => $item->hour_image_caption,
            ],
            'primary' => $item->hour_header,
            'secondary' => $item->hour_subheader,
            'sections' => $item->featured_hours,
            'intro' => $item->hour_intro,
            'hours' => Hour::today(type: $hourType)->first(),
        ];

        $title = '';
        if ($item->type_id === $types->search('Visit')) {
            $title = __('Visit');
        } else {
            $title = $item->title;
        }

        $commonViewData = [
            'item' => $item,
            'contrastHeader' => false,
            'headerMedia' => $headerMedia,
            'socialLinks' => $item->socialLinks,
            'filledLogo' => false,
            'title' => $title,
            'intro' => $item->intro,
            'landingPageType' => Str::slug($item->type),
            'seo' => $this->seo,
            'variation' => $item->variation
        ];

        switch ($item->type_id) {
            case $types->search('Home'):
                $viewData = [
                    'contrastHeader' => true,
                    'filledLogo' => false,
                    'hours' => $hours,
                    'cta_module_image' => $item->imageFront('home_cta_module_image'),
                    'roadblocks' => $this->getLightboxes(),
                ];
                break;

            case $types->search('Visit'):
                $viewData = [
                    'contrastHeader' => true,
                    'primaryNavCurrent' => 'visit',
                    'subnav' => collect([
                        ['label' => 'hours', 'target' => '#hours'],
                        ['label' => 'location', 'target' => '#location'],
                        ['label' => 'admission', 'target' => '#admission']
                    ])
                        ->concat(BlockHelpers::getHeadings($item->blocks))
                        ->concat([['label' => 'FAQs', 'target' => '#FAQs']])
                        ->all(),
                    'hours' => $hours,
                    'visit_map' => $item->imageFront('visit_map'),
                    'menuItems' => $item->menuItems,
                    'locations' => $item->locations,
                    'admission' => [
                        'titles' => $feeTitles,
                        'prices' => $feePrices,
                    ],
                    'accesibility_link' => $item->labels->get('visit_faq_accessibility_link'),
                    'faqs' => $item->faqs->all(),
                ];
                break;

            case $types->search('My Museum Tour'):
                $viewData = [
                    'header_my_museum_tour_icons' => $item->labels->get('header_my_museum_tour_icons'),
                    'header_my_museum_tour_header_image' => $item->imageFront('header_my_museum_tour_header_image'),
                    'header_my_museum_tour_header_image_mobile' => $item->imageFront('header_my_museum_tour_header_image_mobile'),
                    'header_my_museum_tour_text' => $item->labels->get('header_my_museum_tour_text'),
                    'header_my_museum_tour_primary_button_label' => $item->labels->get('header_my_museum_tour_primary_button_label'),
                    'header_my_museum_tour_primary_button_link' => $item->labels->get('header_my_museum_tour_primary_button_link'),
                    'header_my_museum_tour_secondary_button_label' => $item->labels->get('header_my_museum_tour_secondary_button_label'),
                    'header_my_museum_tour_secondary_button_link' => $item->labels->get('header_my_museum_tour_secondary_button_link'),
                    'header_my_museum_tour_icon_choose_title' => $item->labels->get('header_my_museum_tour_icon_choose_title'),
                    'header_my_museum_tour_icon_choose_desc' => $item->labels->get('header_my_museum_tour_icon_choose_desc'),
                    'header_my_museum_tour_icon_personalize_title' => $item->labels->get('header_my_museum_tour_icon_choose_title'),
                    'header_my_museum_tour_icon_personalize_desc' => $item->labels->get('header_my_museum_tour_icon_personalize_desc'),
                    'header_my_museum_tour_icon_finish_title ' => $item->labels->get('header_my_museum_tour_icon_finish_title'),
                    'header_my_museum_tour_icon_finish_desc' => $item->labels->get('header_my_museum_tour_icon_finish_desc'),
                    'tours_create_cta_module_image' => $item->imageFront('tours_create_cta_module_image'),
                    'tours_create_cta_module_action_url' => $item->labels->get('tours_create_cta_module_action_url'),
                    'tours_create_cta_module_header' => $item->labels->get('tours_create_cta_module_header'),
                    'tours_create_cta_module_button_text' => $item->labels->get('tours_create_cta_module_button_text'),
                    'tours_create_cta_module_body' => $item->labels->get('tours_create_cta_module_body'),
                    'tours_tickets_cta_module_image' => $item->imageFront('tours_tickets_cta_module_image'),
                    'tours_tickets_cta_module_action_url' => $item->labels->get('tours_tickets_cta_module_action_url'),
                    'tours_tickets_cta_module_header' => $item->labels->get('tours_tickets_cta_module_header'),
                    'tours_tickets_cta_module_button_text' => $item->labels->get('tours_tickets_cta_module_button_text'),
                    'tours_tickets_cta_module_body' => $item->labels->get('tours_tickets_cta_module_body'),
                ];
                break;

            case $types->search('RLC'):
                $viewData = [
                    'contrastHeader' => true,
                    'hours' => $hours,
                    'location_image' => [
                        'default' => $item->imageFront('rlc_location'),
                        'mobile' => $item->imageFront('rlc_location', 'mobile'),
                    ],
                ];
                break;

            case $types->search('Editorial'):
                $viewData = [
                    'hours' => $hours,
                    'subnav' => collect([['label' => 'Top Stories', 'target' => '#Top Stories']])
                        ->concat(BlockHelpers::getHeadings($item->blocks))
                        ->all(),
                ];
                break;

            case $types->search('Publications'):
                $publications = PrintedPublication::published()->get()->concat(DigitalPublication::published()->notUnlisted()->get())->sortByDesc('publication_date');
                $filters = $item->labels?->get('filters')
                    ? collect($item->labels->get('filters'))->map(function ($filterId) {
                        $category = CatalogCategory::find($filterId);
                        return $category ? [
                            'label' => $category->name,
                            'value' => Str::kebab(Str::lower($category->name))
                        ] : null;
                    })->filter()->values()->toArray()
                    : [];
                $primaryFilters = array_merge(
                    [
                        [
                            'label' => 'All Publications',
                            'value' => 'all'
                        ],
                        [
                            'label' => 'Digital Publications',
                            'value' => 'digital-publication'
                        ],
                        [
                            'label' => 'Print Publications',
                            'value' => 'print-publication'
                        ]
                    ],
                    $filters
                );

                // Get all active categories
                $allCategories = $this->getItemCategories($publications);

                // Filter out categories that exist in primaryFilters
                $primaryFilterValues = collect($primaryFilters)->pluck('value')->toArray();
                $categories = collect($allCategories)->filter(function ($category) use ($primaryFilterValues) {
                    return !in_array($category['data-button-value'], $primaryFilterValues);
                })->values()->toArray();

                $publicationResourcesItems = collect($item->publicationResources()->pluck('resource_title', 'resource_target'))
                ->filter(function ($title, $target) {
                    return !empty($target);
                });

                $publicationResourceLinks = collect();
                if (count($publicationResourcesItems) > 0) {
                    $publicationResourceLinks = $publicationResourcesItems->map(function ($title, $target) {
                        return [
                            'label' => $target,
                            'target' => '#' . $target
                        ];
                    });
                }

                $viewData = [
                    'publications' => $publications,
                    'publicationResources' => $item->publicationResources,
                    'primaryFilters' => $primaryFilters,
                    'categories' => $categories,
                    'sortOptions' => [
                        [
                            'label' => 'Newest To Oldest',
                            'active' => request()->get('sort') == 'datetime::desc',
                            'ajaxScrollTarget' => 'listing',
                            'id' => null,
                            'data-button-value' => 'datetime::desc'
                        ],
                        [
                            'label' => 'Oldest To Newest',
                            'active' => request()->get('sort') == 'datetime::asc',
                            'ajaxScrollTarget' => 'listing',
                            'id' => null,
                            'data-button-value' => 'datetime::asc'
                        ],
                        [
                            'label' => 'Alphabetically',
                            'active' => request()->get('sort') == 'title::desc',
                            'ajaxScrollTarget' => 'listing',
                            'id' => null,
                            'data-button-value' => 'title::desc'
                        ],
                    ],
                    'subnav' => collect(BlockHelpers::getHeadings($item->blocks))
                        ->concat([['label' => 'Publications', 'target' => '#Publications']])
                        ->concat($publicationResourceLinks->toArray())
                        ->concat([
                            [
                                'label' => 'Resources',
                                'target' => '#Resources'
                            ],
                            [
                                'label' => 'Shop<svg aria-hidden="true" class="icon--arrow"><use xlink:href="#icon--arrow"></use></svg>',
                                'target' => 'https://shop.artic.edu/collections/art-institute-books'
                            ],
                        ])
                        ->all(),
                ];
                break;

            case $types->search('Conservation and Science'):
                $viewData = [
                    'subnav' => collect(BlockHelpers::getHeadings($item->blocks)),
                ];
                break;

            case $types->search('Educator Resources'):
                $contentCategories = collect(ResourceCategory::where('type', 'content')->get());
                $audienceCategories = collect(ResourceCategory::where('type', 'audience')->get());

                $viewData = [
                    'contrastHeader' => true,
                    'contentSortOptions' => $contentCategories->map(function ($category) {
                        return [
                            'label' => $category->name,
                            'active' => null,
                            'ajaxScrollTarget' => null,
                            'id' => null,
                            'data-button-value' => $category->name
                        ];
                    }),
                    'audienceSortOptions' => $audienceCategories->map(function ($category) {
                        return [
                            'label' => $category->name,
                            'active' => null,
                            'ajaxScrollTarget' => null,
                            'id' => null,
                            'data-button-value' => $category->name
                        ];
                    }),
                ];
                break;

            case $types->search('Research Center'):
                $viewData = [
                    'subnav' => collect(BlockHelpers::getHeadings($item->blocks))
                        ->concat([['label' => 'FAQs', 'target' => '#faqs']]),
                ];
                break;

            case $types->search('Tipsy'):
                $hero = $item->imageObject('hero', 'default');
                $mobileHero = $item->imageObject('mobile_hero', 'default');
                $viewData = [
                    'contrastHeader' => false,
                    'headerMedia' => array_merge($headerMedia, [
                        'hero' => $hero ? ImageHelpers::aic_convertFromImage($hero) : null,
                        'mobile_hero' => $mobileHero ? ImageHelpers::aic_convertFromImage($mobileHero) : null,
                    ]),
                    'menuItems' => $item->menuItems,
                    'subnav' => collect(BlockHelpers::getHeadings($item->blocks))
                        ->concat([['label' => 'FAQs', 'target' => '#faqs']]),
                    'intro' => $item->labels->get('landing_page_intro'),
                    'description' => $item->labels->get('landing_page_description'),
                    'faqs_heading' => $item->labels->get('tipsy_faqs_heading'),
                    'faqs_link' => $item->labels->get('tipsy_faqs_link'),
                    'faqs_link_label' => $item->labels->get('tipsy_faqs_label'),
                    'faqs' => $item->faqs->all(),
                ];
                break;

            case $types->search('Videos'):
                $viewData = [
                    'contrastHeader' => true,
                    'darkMode' => true,
                    'subnav' => collect(BlockHelpers::getHeadings($item->blocks)),
                ];
                break;

            default:
                $viewData = array();
                break;
        }
        $viewLabels = $item->labels?->toArray() ?? [];

        return array_merge($commonViewData, $viewData, $viewLabels);
    }

    protected function setPageMetaData($item)
    {
        return [
            'type' => 'page',
            'tags' => $item->categories->implode(','),
            'authors' => implode(',', $this->seo->citationAuthor),
            'publish-date' => $item->date->toDateString(),
        ];
    }

    private function getLightboxes()
    {
        $activeLightboxes = Lightbox::orderBy('lightbox_start_date', 'DESC')
            ->where('lightbox_start_date', '<=', Carbon::today())
            ->where('lightbox_end_date', '>=', Carbon::today())
            ->published()
            ->get();

        if (!$activeLightboxes || $activeLightboxes->count() < 1) {
            return null;
        }

        $forAllLightbox = $activeLightboxes->firstWhere('geotarget', Lightbox::GEOTARGET_ALL);

        if (!$forAllLightbox) {
            $forAllLightbox = $activeLightboxes->firstWhere('geotarget', null);
        }

        if ($forAllLightbox) {
            return collect([$this->getLightbox($forAllLightbox)]);
        }

        $displayedLightboxes = collect([
            $activeLightboxes->firstWhere('geotarget', Lightbox::GEOTARGET_LOCAL),
            $activeLightboxes->firstWhere('geotarget', Lightbox::GEOTARGET_NOT_LOCAL),
        ])->filter()->map(function ($lightbox) {
            return $this->getLightbox($lightbox);
        });

        if ($displayedLightboxes->count() > 0) {
            return $displayedLightboxes;
        }

        return collect([$this->getLightbox($activeLightboxes->first())]);
    }

    private function getLightbox($lightbox)
    {
        return [
            'title' => $lightbox->header,
            'subheader' => $lightbox->subheader,
            'intro' => $lightbox->body,
            'action_url' => $lightbox->action_url,
            'form_id' => $lightbox->form_id,
            'form_token' => $lightbox->form_token,
            'form_tlc_source' => $lightbox->form_tlc_source,
            'lightbox_button_text' => $lightbox->lightbox_button_text,
            'variation' => $lightbox->variation,
            'variation_class' => $lightbox->variation_class,
            'expiry_period' => $lightbox->expiry_period,
            'hide_fields' => $lightbox->hide_fields,
            'geotarget' => $this->getLightboxGeotarget($lightbox->geotarget),
            'terms_text' => $lightbox->terms_text,
            'image' => $lightbox->imageFront('cover'),
            'cover_caption' => $lightbox->cover_caption,
        ];
    }

    public function getEditorialHeader()
    {
        $hour = Hour::today()->first();

        $data['date'] = Carbon::now()->format('M d, Y');
        $data['hours'] = $hour->present()->getTodayStatusWithHours();

        return response()->json($data);
    }

    private function getLightboxGeotarget($value = null)
    {
        switch ($value) {
            case Lightbox::GEOTARGET_LOCAL:
                return 'local';

                break;
            case Lightbox::GEOTARGET_NOT_LOCAL:
                return 'not-local';

                break;
            case Lightbox::GEOTARGET_ALL:
                // Passthrough
            default:
                // Also catches null
                return 'all';

                break;
        }
    }

    private function getItemCategories($items)
    {
        $categories = collect();
        $categoryIds = [];

        foreach ($items as $item) {
            if ($item->categories) {
                foreach ($item->categories as $category) {
                    if (!in_array($category->id, $categoryIds)) {
                        $categories->push([
                            'label' => $category->name,
                            'active' => request()->get('category') == $category->id,
                            'ajaxScrollTarget' => 'listing',
                            'id' => $category->id,
                            'data-button-value' => Str::kebab(Str::lower($category->name))
                        ]);
                        $categoryIds[] = $category->id;
                    }
                }
            }
        }

        return $categories;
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
        $landingPageUrl = static function ($m) {
            $slug = method_exists($m, 'getSlug') ? $m->getSlug() : null;

            if (is_string($slug) && $slug !== '' && $slug !== 'home') {
                $path = $slug;

                // Ancestor-aware URL for nested pages with a persisted row.
                if (($m->exists ?? false) && method_exists($m, 'getUrl')) {
                    try {
                        $candidate = trim((string) $m->url, '/');

                        if ($candidate !== '') {
                            $path = $candidate;
                        }
                    } catch (\Throwable $e) {
                        // Fall through to the slug-only path
                    }
                }

                try {
                    return route('pages.slug', ['slug' => $path]);
                } catch (\Throwable $e) {
                    // Fall through to the home route
                }
            }

            try {
                return route('home');
            } catch (\Throwable $e) {
                return null;
            }
        };

        // Home and Visit landing pages describe the museum itself; their
        // WebPage entity points at the global Museum/Organization entity as
        // mainEntity. Every other landing page is a plain WebPage.
        $museumMainEntity = static function ($m) {
            $types = collect(\App\Models\LandingPage::TYPES);

            $typeId = (int) ($m->type_id ?? null);

            if (!in_array($typeId, [$types->search('Home'), $types->search('Visit')], true)) {
                return null;
            }

            return SchemaMapper::orgRef();
        };

        $pageType = static function ($m) {
            $types = collect(\App\Models\LandingPage::TYPES);

            if ((int) ($m->type_id ?? null) === $types->search('Videos')) {
                return 'CollectionPage';
            }

            return 'WebPage';
        };

        return array_merge(
            parent::jsonLdDefinition($model),
            [
                '@type' => $pageType,
                'inLanguage' => SchemaMapper::inLanguage(),
                'description' => SchemaMapper::text('meta_description', 'short_description', 'listing_description', 'description'),
                'url' => $landingPageUrl,
                'mainEntityOfPage' => $landingPageUrl,
                'mainEntity' => $museumMainEntity,
            ]
        );
    }
}
