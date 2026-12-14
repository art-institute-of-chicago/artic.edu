@php
    $listHeading = $block->present()->input('heading');
    $listBrowseLabel = $block->input('browse_label');
    $listBrowseLink = $block->input('browse_link');

    $items = [];
    foreach ($block->children as $item) {
        $item->subtype = $item->present()->input('tag');
        $item->title = $item->present()->input('header');
        $item->shortDesc = $item->present()->input('description');
        $item->url = $item->input('external_link');
        $items[] = $item;
    }
@endphp

@if (!empty($listHeading))
    @component('components.molecules._m-title-bar')
        @slot('links', !empty($listBrowseLabel) && !empty($listBrowseLink) ? [
            [
                'label' => $listBrowseLabel,
                'href'  => $listBrowseLink,
                'id' => Str::slug(strip_tags($listHeading)),
            ]
        ] : null)
        {!! '<span class="o-blocks__title">' . $listHeading . '</span>' !!}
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
