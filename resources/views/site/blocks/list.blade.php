@php
    $theme = $block->input('theme');
    $variation = $block->input('variation');

    $heading = $block->present()->input('heading');
    $description = $block->present()->input('description');

    $items = [];
    foreach ($block->children as $item) {
        $item->subtype = $item->present()->input('tag');
        $item->title = $item->present()->input('header');
        $item->shortDesc = $item->present()->input('description');
        $item->url = $item->input('external_link');
        $items[] = $item;
    }
@endphp

@if ($theme === 'tipsy' && $variation === 'cards')
    <div class="o-blocks__block m-list-block m-list-block--tipsy-cards">
        <div class="m-list-block__inner">
            @if ($heading)
                @component('components.molecules._m-title-bar')
                    @slot('variation', 'm-list-block__heading m-title-bar--no-hr')
                    {!! $heading !!}
                @endcomponent
            @endif

            @component('components.atoms._hr')
                @slot('variation', 'm-list-block__divider')
            @endcomponent

            @if ($description)
                @component('components.blocks._text')
                    @slot('tag', 'div')
                    @slot('font', 'f-secondary')
                    @slot('variation', 'm-list-block__description')
                    {!! SmartyPants::defaultTransform($description) !!}
                @endcomponent
            @endif

            <ul class="m-list-block__cards">
                @foreach ($items as $item)
                    <li class="m-list-block__card">
                        @if (!empty($item->url))
                            <a href="{!! $item->url !!}" class="m-list-block__card-link">
                        @endif
                            @component('components.atoms._img')
                                @slot('class', 'm-list-block__card-img')
                                @slot('image', $item->imageAsArray('image', 'desktop'))
                                @slot('settings', array(
                                    'fit' => 'crop',
                                    'ratio' => '16:9',
                                    'srcset' => ImageHelpers::SRCSET_WIDTHS_SMALL,
                                    'sizes' => ImageHelpers::aic_imageSizes(array(
                                          'xsmall' => '58',
                                          'small' => '46',
                                          'medium' => '46',
                                          'large' => '46',
                                          'xlarge' => '46',
                                    )),
                                ))
                            @endcomponent

                            @if (!empty($item->title))
                                @component('components.atoms._title')
                                    @slot('font', 'f-list-3')
                                    @slot('variation', 'm-list-block__card-title')
                                    @slot('title', $item->title)
                                @endcomponent
                            @endif

                            @if (!empty($item->shortDesc))
                                @component('components.blocks._text')
                                    @slot('tag', 'div')
                                    @slot('font', 'f-secondary')
                                    @slot('variation', 'm-list-block__card-description')
                                    {!! $item->shortDesc !!}
                                @endcomponent
                            @endif
                        @if (!empty($item->url))
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
@else
    @if ($heading)
        @component('components.molecules._m-title-bar')
            {!! $heading !!}
        @endcomponent
    @endif

    @component('components.organisms._o-row-listing')
        @slot('variation', 'o-blocks__block')
        @foreach ($items as $item)
            @component('components.molecules._m-listing----generic-row')
                @slot('item', $item)
                @slot('image', $item->imageAsArray('image', 'desktop'))
                @slot('variation', 'm-listing--inline')
                @slot('titleFont','f-list-2')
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
    @endcomponent
@endif
