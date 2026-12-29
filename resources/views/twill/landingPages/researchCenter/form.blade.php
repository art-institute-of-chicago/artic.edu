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
    <x-twill::formFieldset title="Custom Content" id="researchCenter-custom_content">
        @php
            $blocks = [
                'custom_banner',
                'editorial_block',
                'grid',
                'showcase',
                'tag_banner',
            ];
        @endphp
        <x-twill::block-editor
            name='default'
            :blocks='$blocks'
            withoutSeparator='true'
        />
    </x-twill::formFieldset>
    <x-twill::formFieldset title="FAQs" id="researchCenter-faq">
        <x:twill::input
            name='labels.faq_link_label'
            label='Link Label'
        />
        <x:twill::input
            name='labels.faq_link_url'
            label='Link URL'
        />
        <x-twill::repeater
            type='faqs'
        />
    </x-twill::formFieldset>
    @include('twill.partials.meta', ['showSearchTags' => true])
@stop
