@php
    $showSearchTags ??= false;
    $showJsonLd ??= true;
    $canEditJsonLd = $showJsonLd && \App\Libraries\SchemaOrg\JsonLdTemplate::canEdit();
    $jsonLdEnabled = filled(optional($item ?? null)->meta_json_ld);
@endphp

<x-twill::formFieldset id="metadata" title="Overwrite default metadata (optional)">

    <x-twill::input
        name='meta_title'
        label='Metadata Title'
        note='Omit " | The Art Institute of Chicago"'
    />

    <x-twill::input
        name='meta_description'
        label='Metadata Description'
        type='textarea'
    />

    @if ($showSearchTags)
        <x-twill::input
            name='search_tags'
            label='Internal Search Tags'
            type='textarea'
            note='Comma-separated keywords for internal search only.'
        />
    @endif

    @if ($canEditJsonLd)
        <x-twill::checkbox
            name='meta_json_ld_enabled'
            label='Custom JSON-LD'
            note='Enable to edit and save custom JSON-LD for this page.'
            :default='$jsonLdEnabled'
        />

        <x-twill::formConnectedFields
            field-name='meta_json_ld_enabled'
            :field-values='true'
            :render-for-blocks='false'
            :keep-alive='true'
        >
            <x-twill::input
                name='meta_json_ld'
                label='Custom JSON-LD'
                type='textarea'
                :rows='12'
                note='Overrides the generated JSON-LD entity.'
            />

            <p>
                <a href="https://validator.schema.org/" target="_blank" rel="noopener noreferrer">Validate your JSON-LD at validator.schema.org</a>
            </p>
        </x-twill::formConnectedFields>
    @endif

</x-twill::formFieldset>
