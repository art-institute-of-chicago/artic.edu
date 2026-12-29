@extends('twill::layouts.form')

@section('contentFields')
    <x-twill::input
        name='title'
        label='Title'
    />

    <x-twill::wysiwyg
        name='listing_description'
        label='Listing description'
        note='Max 255 characters'
        :maxlength="255"
        :toolbar-options="[ 'italic' ]"
    />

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
@stop

@section('fieldsets')
    <x-twill::formFieldset title="Custom Content" id="custom-custom_content">
        @php
            $blocks = BlockHelpers::getBlocksForEditor([
                'artwork',
                'button',
                'custom_banner',
                'editorial_block',
                'event',
                'feature_2x',
                'feature_4x',
                'feature_block',
                'featured_pages_grid',
                'gallery_new',
                'grid',
                'hr',
                'image',
                'list',
                'media_embed',
                'mobile_app',
                'paragraph',
                'showcase_multiple',
                'showcase',
                'split_block',
                'tag_banner',
            ]);
        @endphp
        <x-twill::block-editor
            name='default'
            :blocks='$blocks'
            withoutSeparator='true'
        />
    </x-twill::formFieldset>
    @include('twill.partials.meta', ['showSearchTags' => true])
@stop
