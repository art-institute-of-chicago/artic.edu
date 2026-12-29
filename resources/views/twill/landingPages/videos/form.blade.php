@extends('twill::layouts.form')
@section('contentFields')
    <x-twill::input
        name='intro'
        label='Introduction'
        type='textarea'
    />

    <x-twill::medias
        name='listing_image'
        label='Listing image'
    />

    @php
        $blocks = BlockHelpers::getBlocksForEditor([
            'custom_banner',
            'playlist_grid',
            'video_grid',
    ]);
    @endphp
    <x-twill::block-editor
        :blocks="$blocks"
    />

    @include('twill.partials.meta', ['showSearchTags' => true])
@stop
