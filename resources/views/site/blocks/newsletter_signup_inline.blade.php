@php
    $theme = $block->input('theme');
    $variation = $block->input('variation');
    $image = ($theme == 'tipsy') ? $block->imageAsArray('image', 'desktop') : null;
@endphp

@component('components.molecules._m-aside-newsletter')
    @slot('variation', 'm-aside-newsletter--inline o-blocks__block'
        .($theme ? ' m-aside-newsletter--'.$theme : '')
        .($variation ? ' m-aside-newsletter--variation-'.$variation : ''))
    @slot('placeholder', 'Email Address')
    @slot('list', $block->input('list'))
    @slot('copy', $block->present()->input('copy'))
    @slot('subtitle', ($theme == 'tipsy') ? $block->present()->input('subtitle') : null)
    @slot('buttonText', ($theme == 'tipsy') ? $block->present()->input('button_text') : null)
    @slot('disclaimer', ($theme == 'tipsy') ? $block->present()->input('disclaimer') : null)
    @slot('image', $image)
    @slot('imageSettings', [
        'srcset' => ImageHelpers::SRCSET_WIDTHS_SMALL,
        'sizes' => '(min-width: 600px) 293px, 100vw',
    ])
@endcomponent
