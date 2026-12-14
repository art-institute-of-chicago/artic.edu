@extends('twill::layouts.form')

@section('contentFields')
    <x-twill::select
        name='variation'
        label='Page variation'
        placeholder='Select page variation'
        default='default'
        :options="[
            ['value' => 'default', 'label' => 'Default'],
            ['value' => 'membership', 'label' => 'Membership'],
        ]"
    />

    <x-twill::input
        name='title'
        label='Title'
    />

    <x-twill::input
        name='intro'
        label='Intro'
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

    <x-twill::formConnectedFields
        field-name='variation'
        :field-values="['default']"
        :render-for-blocks='false'
        :keep-alive='true'
    >
        <x-twill::formFieldset title="Events" id="events-section">
            @php
                $eventsSectionBlocks = BlockHelpers::getBlocksForEditor(['list', 'events']);
            @endphp
            <x-twill::block-editor
                name='events'
                :blocks='$eventsSectionBlocks'
                withoutSeparator='true'
            />
        </x-twill::formFieldset>

        <x-twill::formFieldset title="Membership Banner" id="membership-banner">
            @php
                $membershipBlocks = BlockHelpers::getBlocksForEditor(['custom_banner']);
            @endphp
            <x-twill::block-editor
                name='membership'
                :blocks='$membershipBlocks'
                withoutSeparator='true'
            />
        </x-twill::formFieldset>
    </x-twill::formConnectedFields>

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
