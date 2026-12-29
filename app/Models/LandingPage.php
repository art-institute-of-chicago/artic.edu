<?php

namespace App\Models;

use A17\Twill\Models\Behaviors\HasFiles;
use A17\Twill\Models\Behaviors\HasPosition;
use A17\Twill\Models\Behaviors\HasRevisions;
use A17\Twill\Models\Behaviors\HasSlug;
use A17\Twill\Models\Behaviors\Sortable;
use App\Models\Behaviors\HasApiRelations;
use App\Models\Behaviors\HasBlocks;
use App\Models\Behaviors\HasPageTree;
use App\Models\Behaviors\HasMedias;
use App\Models\Behaviors\HasMediasEloquent;
use App\Models\Behaviors\HasRelated;
use App\Models\Slugs\LandingPageSlug;
use Illuminate\Database\Eloquent\Casts\AsCollection;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Kalnoy\Nestedset\NodeTrait;

class LandingPage extends AbstractModel implements Sortable
{
    use HasFactory;
    use HasSlug;
    use HasRevisions;
    use HasPosition;
    use HasMedias;
    use HasFiles;
    use HasMediasEloquent;
    use HasApiRelations;
    use Transformable;
    use HasRelated;
    use HasBlocks;
    use NodeTrait;
    use HasPageTree;

    public const DEFAULT_TYPE = 'Default';

    public const TIPSY = 'Tipsy';

    public const TYPES = [
        0 => 'RLC',
        1 => 'Home',
        // 2 => 'Exhibitions and Events',
        // 3 => 'Collection',
        4 => 'Visit',
        // 5 => 'Articles',
        // 6 => 'Exhibition History',
        // 7 => 'Art and Ideas',
        // 8 => 'Research and Resources',
        // 9 => 'Articles and Publications',
       10 => 'Editorial',
       11 => 'My Museum Tour',
       12 => 'Publications',
       13 => 'Conservation and Science',
       14 => 'Research Center',
       15 => 'Educator Resources',
       16 => 'Videos',
       17 => 'Tipsy',
       99 => 'Default',
    ];

    protected $presenter = 'App\Presenters\Admin\LandingPagePresenter';

    protected $dispatchesEvents = [
        'saved' => \App\Events\UpdateLandingPage::class,
    ];

    protected $fillable = [
        'published',
        'position',
        'parent_id',
        'type_id',
        'title',
        'intro',
        'listing_description',
        'meta_title',
        'meta_description',
        'meta_json_ld',
        'search_tags',
        'header_variation',
        'variation',
        'header_cta_button_link',
        'header_cta_button_label',
        'header_cta_title',
        'header_cta_description',
        'hide_hours',
        'hour_intro',
        'hour_image_caption',
        'hour_header',
        'hour_subheader',
        'labels',
        'active',
    ];

    protected $appends = [
        'type',
    ];

    public $casts = [
        'labels' => AsCollection::class,
        'published' => 'boolean',
    ];

    public $attributes = [
        'published' => false,
    ];

    public $slugAttributes = [
        'title',
    ];

    public $mediasParams = [
        'hero' => [
            'default' => [
                [
                    'name' => 'default',
                    'ratio' => null,
                ],
            ],
            'square' => [
                [
                    'name' => 'square',
                    'ratio' => 1,
                ],
            ],
        ],
        'mobile_hero' => [
            'default' => [
                [
                    'name' => 'default',
                    'ratio' => null,
                ],
            ],
        ],
        'visit_featured_hour' => [
            'default' => [
                [
                    'name' => 'default',
                    'ratio' => 16 / 9,
                ],
            ],
        ],
        'visit_accessibility' => [
            'default' => [
                [
                    'name' => 'default',
                    'ratio' => 16 / 9,
                ],
            ],
        ],
        'visit_map' => [
            'default' => [
                [
                    'name' => 'default',
                    'ratio' => 1,
                ],
            ],
        ],
        'visit_city_pass' => [
            'default' => [
                [
                    'name' => 'default',
                    'ratio' => 9 / 5,
                ],
            ],
        ],
        'exhibition_history_intro' => [
            'default' => [
                [
                    'name' => 'default',
                    'ratio' => 16 / 9,
                ],
            ],
        ],
        'home_cta_module_image' => [
            'default' => [
                [
                    'name' => 'default',
                    'ratio' => 25 / 4,
                ],
            ],
        ],
        'research_landing_image' => [
            'default' => [
                [
                    'name' => 'default',
                    'ratio' => 40 / 27,
                ],
            ],
        ],
        'rlc_location' => [
            'default' => [
                [
                    'name' => 'default',
                    'ratio' => 1,
                ],
            ],
            'mobile' => [
                [
                    'name' => 'mobile',
                    'ratio' => 16 / 9,
                ],
            ],
        ],
        'header_my_museum_tour_header_image' => [
            'default' => [
                [
                    'name' => 'default',
                    'ratio' => 2267 / 742,
                ],
            ],
        ],
        'header_my_museum_tour_header_image_mobile' => [
            'default' => [
                [
                    'name' => 'default',
                    'ratio' => 16 / 9,
                ],
            ],
        ],
        'header_my_museum_tour_header_image_pdf' => [
            'default' => [
                [
                    'name' => 'default',
                    'ratio' => 1389 / 782,
                ],
            ],
        ],
        'tours_create_cta_module_image' => [
            'default' => [
                [
                    'name' => 'default',
                    'ratio' => 25 / 4,
                ],
            ],
        ],
        'tours_tickets_cta_module_image' => [
            'default' => [
                [
                    'name' => 'default',
                    'ratio' => 25 / 4,
                ],
            ],
        ],
        'listing_image' => [
            'default' => [
                [
                    'name' => 'default',
                    'ratio' => null,
                ],
            ],
        ],
        'nav_image' => [
            'default' => [
                [
                    'name' => 'default',
                    'ratio' => 239 / 170,
                ],
            ],
        ],
    ];

    /**
     * A list of file roles
     */
    public $filesParams = ['video'];

    public function type(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes): string => collect(self::TYPES)->get($attributes['type_id'] ?? null) ?? self::DEFAULT_TYPE,
        );
    }

    public function scopeIds($query, $ids = []): Builder
    {
        return $query->whereIn('id', $ids);
    }

    public function scopeById($query, $id = null): Builder
    {
        if (empty($id)) {
            return $query;
        }

        return $query->join('landing_page_slugs', function ($join) use ($id) {
            $join->on('landing_page_slugs.landing_page_id', 'landing_pages.id')
                 ->where('landing_page_slugs.id', $id)
                 ->where('landing_page_slugs.active', true)
                 ->whereNull('landing_page_slugs.deleted_at');
        });
    }

    public function scopeType($query, $type = null): Builder
    {
        if (empty($type)) {
            return $query;
        }

        return $query->where('type_id', collect(LandingPage::TYPES)->search($type) ?? 99);
    }

    /**
     * TEMP_TIPSY_EXHIBITION: the configured Tipsy page, in its configured window.
     */
    public static function tipsyExhibition(string $placement): ?self
    {
        if (self::tipsyExhibitionWindow() !== $placement) {
            return null;
        }

        $id = config('aic.tipsy_exhibition.id');

        if (blank($id)) {
            return null;
        }

        $page = static::query()
            ->published()
            ->type(self::TIPSY)
            ->find($id);

        // Its slug is what the listing links to, so a page without one is unusable
        return filled($page?->getSlug()) ? $page : null;
    }

    /**
     * TEMP_TIPSY_EXHIBITION: the configured run dates, shown as the listing's dates.
     */
    public static function tipsyExhibitionDates(): array
    {
        if (!config('aic.tipsy_exhibition.enabled', false)) {
            return [null, null];
        }

        $start = config('aic.tipsy_exhibition.start');
        $end = config('aic.tipsy_exhibition.end');

        if (blank($start) || blank($end)) {
            return [null, null];
        }

        try {
            return [Carbon::parse($start), Carbon::parse($end)];
        } catch (\Exception) {
            return [null, null];
        }
    }

    /**
     * TEMP_TIPSY_EXHIBITION: 'current', 'upcoming', or null when it is not standing in.
     */
    public static function tipsyExhibitionWindow(): ?string
    {
        [$start, $end] = self::tipsyExhibitionDates();

        if (!$start || !$end) {
            return null;
        }

        $now = Carbon::now();

        if ($now->lt($start->startOfDay())) {
            return 'upcoming';
        }

        return $now->lte($end->endOfDay()) ? 'current' : null;
    }

    public function artworks()
    {
        return $this->apiElements()->where('relation', 'landingArtworks');
    }

    public function admissions()
    {
        return $this->hasMany(Admission::class)->orderBy('position');
    }

    public function artists()
    {
        return $this->hasMany(HomeArtist::class)->orderBy('position');
    }

    public function locations()
    {
        return $this->hasMany(Location::class)->orderBy('position');
    }

    public function dining_hours() // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps
    {
        return $this->hasMany(DiningHour::class)->orderBy('position');
    }

    public function faqs()
    {
        return $this->hasMany(Faq::class)->orderBy('position');
    }

    public function socialLinks()
    {
        return $this->hasMany(SocialLink::class)->orderBy('position');
    }

    public function families()
    {
        return $this->hasMany(Family::class)->orderBy('position');
    }

    public function featured_hours() // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps
    {
        return $this->hasMany(FeaturedHour::class)->orderBy('position');
    }

    public function whatToExpects()
    {
        return $this->hasMany(WhatToExpect::class)->orderBy('position');
    }

    public function menuItems()
    {
        return $this->hasMany(MenuItem::class)->orderBy('position');
    }

    public function publicationResources()
    {
        return $this->hasMany(PublicationResource::class)->orderBy('position');
    }

    public function articlesCategories()
    {
        return $this->belongsToMany(\App\Models\Category::class, 'landing_page_article_categories')->withPivot('position')->orderBy('position');
    }

    public function artArticles()
    {
        return $this->belongsToMany(\App\Models\Article::class, 'landing_page_art_articles')->withPivot('position')->orderBy('position');
    }
    public function artCategoryTerms()
    {
        return $this->apiElements()->where('relation', 'artCategoryTerms');
    }

    public function experiences()
    {
        return $this->belongsToMany(\App\Models\Experience::class, 'experience_page')->withPivot('position')->orderBy('experience_page.position');
    }

    public function researchResourcesStudyRooms()
    {
        return $this->belongsToMany(\App\Models\GenericPage::class, 'research_resource_study_room_pages')->withPivot('position')->orderBy('research_resource_study_room_pages.position', 'asc');
    }

    public function researchResourcesStudyRoomMore()
    {
        return $this->belongsToMany(\App\Models\GenericPage::class, 'research_resource_study_room_more_pages')->withPivot('position')->orderBy('research_resource_study_room_more_pages.position', 'asc');
    }

    public function videos()
    {
        return $this->belongsToMany(\App\Models\Video::class);
    }

    public function genericPages()
    {
        return $this->belongsToMany(\App\Models\GenericPage::class, 'landing_page_generic_pages')->withPivot('position')->orderBy('landing_page_generic_pages.position', 'asc');
    }

    public function landingPageSlug()
    {
        return $this->hasOne(LandingPageSlug::class, 'slug');
    }

    protected function transformMappingInternal()
    {

        return [
            [
                'name' => 'published',
                'doc' => 'Published?',
                'type' => 'boolean',
                'value' => function () {
                    return $this->published;
                },
            ],

            [
                'name' => 'type_id',
                'doc' => 'Type of Page',
                'type' => 'integer',
                'value' => function () {
                    return $this->type_id;
                },
            ],

            [
                'name' => 'type_title',
                'doc' => 'Type of Page',
                'type' => 'integer',
                'value' => function () {
                    return $this->type;
                },
            ],

            [
                'name' => 'title',
                'doc' => 'Title',
                'type' => 'string',
                'value' => function () {
                    return $this->title;
                }
            ],

            [
                'name' => 'intro',
                'doc' => 'Intro',
                'type' => 'string',
                'value' => function () {
                    return $this->intro;
                },
            ],

            [
                'name' => 'labels',
                'doc' => 'Labels',
                'type' => 'string',
                'value' => function () {
                    return $this->labels;
                },
            ],

            [
                'name' => 'slug',
                'doc' => 'slug',
                'type' => 'string',
                'value' => function () {
                    return $this->slug;
                },
            ],

            [
                'name' => 'content',
                'doc' => 'content',
                'type' => 'string',
                'value' => function () {
                    return $this->blocks;
                },
            ],

        ];
    }

    public function getUrlAttribute()
    {
        return $this->getUrl();
    }

    public function getUrl($prefix = '')
    {
        $url = '';

        foreach ($this->ancestors()->defaultOrder()->get() as $item) {
            $url = $url . '/' . $item->slug;
        }
        $url = $url . '/' . $this->slug;

        return $prefix . $url;
    }
}
