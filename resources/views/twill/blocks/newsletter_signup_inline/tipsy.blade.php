<x-twill::formConnectedFields
    field-name='theme'
    field-values='tipsy'
    :render-for-blocks='true'
    :keep-alive='true'
>
    <x-twill::select
        name='variation'
        label='Variation'
        :options="[
            [
                'value' => 'default',
                'label' => 'Default',
            ],
        ]"
    />

    <x-twill::wysiwyg
        name='subtitle'
        label='Subtitle'
        :maxlength='160'
        :toolbar-options="[ 'bold', 'italic' ]"
        :translated='true'
    />

    <x-twill::input
        name='button_text'
        label='Button text'
        :maxlength='30'
        :translated='true'
    />

    <x-twill::wysiwyg
        name='disclaimer'
        label='Disclaimer'
        :maxlength='160'
        :toolbar-options="[ 'bold', 'italic' ]"
        :translated='true'
    />

    <x-twill::medias
        name='image'
        label='Image'
        :max='1'
        :withVideoUrl='false'
    />
</x-twill::formConnectedFields>
