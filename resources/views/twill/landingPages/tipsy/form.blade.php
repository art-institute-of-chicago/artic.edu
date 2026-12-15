@extends('twill::layouts.form')

@section('contentFields')
    <x-twill::input
        name='title'
        label='Title'
    />

    <x-twill::input
        name='labels.landing_page_intro'
        label='Intro'
    />

    <x-twill::input
        name='labels.landing_page_description'
        label='Description'
    />

    <x-twill::medias
        name='hero'
        label='Hero image'
        note='Minimum image width 3000px'
    />

    <x-twill::medias
        name='mobile_hero'
        label='Hero image, mobile'
        note='Minimum image width 2000px'
    />
@stop

@section('fieldsets')
    <x-twill::formFieldset title="Navigation Menu" id="nav-menu">
        <x-twill::repeater
            type="menu_items"
        />
    </x-twill::formFieldset>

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
                'newsletter_signup_inline',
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
            name='labels.tipsy_faqs_heading'
            label='FAQs Heading'
        />

        <x-twill::input
            name='labels.tipsy_faqs_label'
            label="FAQs Link Label"
        />

        <x-twill::input
            name='labels.tipsy_faqs_link'
            label='FAQs Link'
        />

        <x-twill::repeater
            type="faqs"
        />
    </x-twill::formFieldset>
@stop
