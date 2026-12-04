@php
    $currentUrl = explode('/', request()->url());
    $type = in_array('landingPages', $currentUrl) ? \App\Models\LandingPage::find(intval($currentUrl[5]))?->type : null;
    if ($type == 'Default') {
        $type = null;
    }
@endphp

@twillBlockTitle('Newsletter signup inline')
@twillBlockIcon('text')

@include('twill.partials.theme', ['types' => [$type]])

@includeIf('twill.blocks.newsletter_signup_inline.' . str($type)->slug())

<x-twill::input
    name='copy'
    label='Custom copy'
    note='Override default copy'
    :maxlength='60'
    :translated='true'
/>

@php
    $options = [];

    foreach (\App\Models\ExactTargetList::getList()->toArray() as $value => $label) {
        $options[] = [
            'value' => $value,
            'label' => $label,
        ];
    }
@endphp

<x-twill::select
    name='list'
    label='Newsletter target list'
    :options="$options"
/>
