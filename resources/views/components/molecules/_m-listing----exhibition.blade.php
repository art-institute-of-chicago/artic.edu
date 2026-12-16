@php
    // TEMP_TIPSY_EXHIBITION: every `$isTipsy` check below belongs to this feature
    $isTipsy = $item instanceof \App\Models\LandingPage;
    [$tipsyStart, $tipsyEnd] = $isTipsy ? \App\Models\LandingPage::tipsyExhibitionDates() : [null, null];
    $itemImage = $isTipsy ? ($item->imageFront('listing_image') ?? $item->imageFront('hero')) : $item->imageFront('hero');
    if ($isTipsy) {
        $imageSettings = array_merge(is_array($imageSettings ?? null) ? $imageSettings : [], ['crop' => 'center']);
    }
    if (isset($variation) and ((strrpos($variation, '--hero') > 0) or (strrpos($variation, '--feature') > 0))) {
        $hoverBar = '';
    } else {
        $hoverBar = ' m-listing--hover-bar';
    }
@endphp
<{{ $tag ?? 'li' }} class="m-listing m-listing--w-meta-bottom{{ $hoverBar }}{{ (isset($variation)) ? ' '.$variation : '' }}{{ $item->isClosingSoon ? " m-listing--limited" : "" }}{{ $item->isNowOpen ? " m-listing--new" : "" }}{{ $item->exclusive ? " m-listing--membership" : "" }}"{!! (isset($variation) and strrpos($variation, "--hero") > -1 and !$item->videoFront) ? ' data-behavior="blurMyBackground"' : '' !!}">
    <a href="{{ $isTipsy ? $item->getUrl() : route('exhibitions.show', $item) }}" class="m-listing__link"{!! (isset($gtmAttributes)) ? ' '.$gtmAttributes.'' : '' !!}>
        @if (!isset($hideImage) || (isset($hideImage) && !($hideImage)))
            <span class="m-listing__img{{ (isset($imgVariation)) ? ' '.$imgVariation : '' }}{{ ($item->videoFront) ? ' m-listing__img--video' : '' }}"{{ (isset($variation) and strrpos($variation, "--hero") > -1 and !$item->videoFront) ? ' data-blur-img' : '' }}>
                @if (isset($image) || $itemImage)
                    @if ($isHero ?? false)
                        @component('components.atoms._img')
                            @slot('image', $image ?? $itemImage)
                            @slot('settings', $imageSettings ?? '')
                            @slot('class', 'img-hero-desktop')
                        @endcomponent
                        @component('components.atoms._img')
                            @slot('image', $imageMobile ?? $item->imageFront('mobile_hero') ?? $image ?? $itemImage)
                            @slot('settings', $imageSettings ?? '')
                            @slot('class', 'img-hero-mobile')
                        @endcomponent
                    @else 
                        @component('components.atoms._img')
                            @slot('image', $image ?? $itemImage)
                            @slot('settings', $imageSettings ?? '')
                        @endcomponent
                    @endif
                    @unless ($isTipsy)
                        @component('components.molecules._m-listing-video')
                            @slot('item', $item)
                            @slot('image', $image ?? null)
                        @endcomponent
                    @endunless
                @else
                    <span class="default-img"></span>
                @endif
                <span class="m-listing__img__overlay"></span>
            </span>
        @endif
        <span class="m-listing__meta"{{ (isset($variation) and strrpos($variation, "--hero") > -1) ? ' data-blur-clip-to' : '' }}>
            <span class="m-listing__types f-tag">
                @if ($item->exclusive)
                    @component('components.atoms._type')
                        @slot('variation', 'type--membership')
                        @slot('font', '')
                        Member Exclusive
                    @endcomponent
                @else
                    @component('components.atoms._type')
                        @slot('font', '')
                        {!! $isTipsy ? 'Exhibition' : $item->present()->exhibitionType !!}
                    @endcomponent
                @endif

                @if ($item->isClosed)
                    @component('components.atoms._type')
                        @slot('variation', 'type--limited')
                        @slot('font', '')
                        Closed
                    @endcomponent
                @else
                    @if ($item->isClosingSoon)
                        @component('components.atoms._type')
                            @slot('variation', 'type--limited')
                            @slot('font', '')
                            Closing Soon
                        @endcomponent
                    @elseif ($item->isNowOpen)
                        @component('components.atoms._type')
                            @slot('variation', 'type--new')
                            @slot('font', '')
                            Now Open
                        @endcomponent
                    @elseif ($item->exclusive)
                        @component('components.atoms._type')
                            @slot('variation', 'type--membership')
                            @slot('font', '')
                            Member Exclusive
                        @endcomponent
                    @endif
                @endif
            </span>
            <br>
            @component('components.atoms._title')
                @slot('font', $titleFont ?? 'f-list-3')
                @slot('title', $isTipsy ? $item->title : $item->present()->title)
                @slot('title_display', $isTipsy ? null : $item->present()->title_display)
            @endcomponent
            <br>
            @php
                $showDescription = !$isTipsy && (
                    !isset($hideDescription) || (
                        isset($hideDescription) && !($hideDescription)
                    )
                ) && (
                    !empty($variation) &&
                    strpos($variation, 'm-listing--hero') === false &&
                    strpos($variation, 'm-listing--feature') === false &&
                    $item->list_description
                );
            @endphp
            {{-- WEB-2018: For related content, we want to hide the description, but show dates --}}
            @if ($showDescription)
                @component('components.atoms._short-description')
                    {!! StringHelpers::truncateStr($item->present()->list_description) !!}
                @endcomponent
                <br>
            @endif
            @if (!$isTipsy && !empty($variation) && $variation === 'm-listing--hero')
                @component('components.organisms._o-preview-dates')
                    @slot('previewDateStart', $item->member_preview_start_date)
                    @slot('previewDateEnd', $item->member_preview_end_date)
                @endcomponent
                <br>
            @endif
            @if ($isTipsy && $tipsyStart && $tipsyEnd)
                @component('components.organisms._o-public-dates')
                    @slot('dateStart', $tipsyStart)
                    @slot('dateEnd', $tipsyEnd)
                @endcomponent
            @elseif (!$isTipsy && !$item->isOngoing)
                @component('components.organisms._o-public-dates')
                    @slot('date', $item->present()->date)
                    @slot('dateStart', $item->present()->startAt)
                    @slot('dateEnd', $item->present()->endAt)
                    @slot('formattedDate', $item->present()->date_display_override)
                @endcomponent
            @endif
        </span>
    </a>
</{{ $tag ?? 'li' }}>
