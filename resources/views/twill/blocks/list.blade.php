@php
    $currentUrl = explode('/', request()->url());
    $type = in_array('landingPages', $currentUrl) ? \App\Models\LandingPage::find(intval($currentUrl[5]))?->type : null;
    if ($type == 'Default') {
        $type = null;
    }
@endphp

@twillBlockTitle('List')
@twillBlockIcon('text')

@include('twill.partials.theme', ['types' => [$type]])

@includeIf('twill.blocks.list.' . str($type)->slug())

<x-twill::repeater
    type="list_item"
/>
