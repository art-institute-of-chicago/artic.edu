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
            [
                'value' => 'cards',
                'label' => 'Cards',
            ],
        ]"
    />

    <x-twill::input
        name='heading'
        label='Heading'
        :translated='true'
    />

    <x-twill::wysiwyg
        name='description'
        label='Description'
        :rows='4'
        :toolbar-options="[ 'italic' ]"
        :translated='true'
    />
</x-twill::formConnectedFields>
