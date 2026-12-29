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
        name='listing_image'
        label='Listing image'
    />
@stop

@section('fieldsets')
    <x-twill::formFieldset title="Custom Content" id="conservationAndScience-custom_content">
        @php
            $blocks = [
                'editorial_block',
                'event',
                'gallery_new',
                'grid',
                'hr',
                'image_slider',
                'list',
                'showcase',
            ];
        @endphp
        <x-twill::block-editor
            name='default'
            :blocks='$blocks'
            withoutSeparator='true'
        />
    </x-twill::formFieldset>
    <x-twill::formFieldset title="FAQs" id="conservationAndScience-faq">
        <x-twill::repeater
            type='faqs'
        />
    </x-twill::formFieldset>
    @include('twill.partials.meta', ['showSearchTags' => true])
@stop
