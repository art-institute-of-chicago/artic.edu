<x-twill::select
    name='variation'
    label='Variation'
    :options="[
        [
            'value' => '',
            'label' => 'Default',
        ],
        [
            'value' => 'member',
            'label' => 'Member',
        ],
    ]"
/>

<x-twill::input
    name='heading'
    label='Heading'
/>

<x-twill::wysiwyg
    name='title'
    label='Title'
    :maxlength='150'
    :required='true'
    :toolbar-options="[ 'bold', 'italic', 'underline' ]"
/>
