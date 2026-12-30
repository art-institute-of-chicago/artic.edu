<x-twill::select
    name='variation'
    label='Variation'
    :options="[
        [
            'value' => 'visit',
            'label' => 'Visit',
        ],
        [
            'value' => 'visit-member',
            'label' => 'Visit - Member',
        ],
        [
            'value' => 'shop',
            'label' => 'Shop',
        ],
        [
            'value' => 'shop-member',
            'label' => 'Shop - Member',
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
    :toolbar-options="[ 'bold', 'italic', 'underline', 'link' ]"
/>
