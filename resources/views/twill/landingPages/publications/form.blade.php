@php
    $categoriesList = \App\Models\CatalogCategory::all()->pluck('name', 'id')->toArray();
@endphp

@extends('twill::layouts.form')

@section('contentFields')

<x-twill::select
    name='header_variation'
    label='Header Style'
    placeholder='Select style of page header'
    default='default'
    :options="[
        [
            'value' => 'default',
            'label' => 'Default'
        ],
        [
            'value' => 'small',
            'label' => 'Small Image'
        ],
        [
            'value' => 'cta',
            'label' => 'Call to action'
        ],
        [
            'value' => 'feature',
            'label' => 'Featured Content'
        ]
    ]"
/>

<hr/>

<x-twill::formConnectedFields
    field-name='header_variation'
    :field-values="['default', 'small', 'cta']"
    :render-for-blocks='false'
    :keep-alive='true'
>

    <x-twill::medias
        name='hero'
        label='Hero image'
        note='Minimum image width 3000px'
    />

    <x-twill::files
        name='video'
        label='Hero video'
        note='Add an MP4 file'
    />

    <x-twill::medias
        name='mobile_hero'
        label='Hero image, mobile'
        note='Minimum image width 2000px'
    />

</x-twill::formConnectedFields>

<x-twill::formConnectedFields
    field-name='header_variation'
    field-values="cta"
    :render-for-blocks='false'
    :keep-alive='true'
>

    <x-twill::input
        name='header_cta_title'
        label='CTA Title'
    />

    <x-twill::input
        name='header_cta_button_label'
        label='Button Label'
    />

    <x-twill::input
        name='header_cta_button_link'
        label='Button Link'
    />

</x-twill::formConnectedFields>

<x-twill::wysiwyg
    name='listing_description'
    label='Listing description'
    note='Max 255 characters'
    :maxlength="255"
    :toolbar-options="[ 'italic' ]"
/>

@stop

@section('fieldsets')

<x-twill::formFieldset title="Custom Content" id="custom_content">

    @formField('block_editor', [
        'blocks' => BlockHelpers::getBlocksForEditor([
            '360_embed',
            '360_modal',
            '3d_embed',
            '3d_model',
            '3d_tour',
            'artwork',
            'audio_player',
            'button',
            'citation',
            'collection_block',
            'custom_banner',
            'digital_label',
            'editorial_block',
            'feature_block',
            'featured_pages_grid',
            'gallery_new',
            'grid',
            'hr',
            'image',
            'image_slider',
            'media_embed',
            'mirador_embed',
            'mirador_modal',
            'paragraph',
            'quote',
            'showcase',
            'split_block',
            'stories_block',
            'tour_stop',
            'video',
            'vtour_embed'
        ])
    ])

</x-twill::formFieldset>

<x-twill::formFieldset id="filter" title="Set primary filters for search">

    @php
        $categories = collect($categoriesList)->map(function($name, $id) {
            return [
                'value' => $id,
                'label' => $name,
            ];
        })->values()->toArray();
    @endphp

    <x-twill::multi-select
        name='labels.filters'
        label='Filters'
        placeholder='Add filters'
        :options='$categories'
    />

</x-twill::formFieldset>

<x-twill::formFieldset id="resources" title="Section of provided resources">

    <x-twill::repeater
        type='publication_resources'
    />

</x-twill::formFieldset>

@include('twill.partials.meta', ['showSearchTags' => true])

@stop
