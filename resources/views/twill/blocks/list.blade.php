@twillBlockTitle('List')
@twillBlockIcon('text')

<x-twill::input
    name='heading'
    label='Heading'
/>

<x-twill::formColumns>
    <x-slot:left>
        <x-twill::input
            name='browse_label'
            label='Browse label'
            :maxlength='60'
        />
    </x-slot>
    <x-slot:right>
        <x-twill::input
            name='browse_link'
            label='Browse link'
            :maxlength='60'
        />
    </x-slot>
</x-twill::formColumns>

<x-twill::repeater
    type="list_item"
/>
