@extends('twill::layouts.form')

@section('contentFields')
    <x-twill::input
        name='title'
        label='Title'
    />

    <x-twill::input
        name='intro'
        label='Intro'
    />
@stop

@section('fieldsets')
    <x-twill::formFieldset title="Custom Content" id="custom_content">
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

    <x-twill::formFieldset title="FAQs" id="faq">
        <x-twill::input
            name='labels.tipsy_faqs_label'
            label='More FAQs Label'
        />

        <x-twill::input
            name='labels.tipsy_faqs_link'
            label='More FAQs Link'
        />

        <x-twill::input
            name='labels.tipsy_faq_more_link'
            label="More FAQs and guidelines link"
        />

        <x-twill::repeater
            type="faqs"
        />
    </x-twill::formFieldset>
@stop
