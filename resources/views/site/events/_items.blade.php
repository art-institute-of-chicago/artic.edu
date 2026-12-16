@foreach ($eventsByDay as $date => $events)
    @component('components.molecules._m-date-listing')
        @slot('date', $date)
        @slot('events', $events)
        @if (isset($variation))
            @slot('variation', $variation)
        @endif

        @if ($date == \Carbon\Carbon::today()->format("Y-m-d"))
            @slot('ongoing', $ongoing)
        @endif

        @slot('imageSettings', array(
            'fit' => 'crop',
            'ratio' => '16:9',
            'srcset' => ImageHelpers::SRCSET_WIDTHS_SMALL,
            'sizes' => ImageHelpers::aic_imageSizes(array(
                  'xsmall' => '58',
                  'small' => '13',
                  'medium' => '13',
                  'large' => '13',
                  'xlarge' => '13',
            )),
        ))
        @slot('imageSettingsOnGoing', array(
            'fit' => 'crop',
            'ratio' => '16:9',
            'srcset' => ImageHelpers::SRCSET_WIDTHS_SMALL,
            'sizes' => ImageHelpers::aic_imageSizes(array(
                  'xsmall' => '58',
                  'small' => '7',
                  'medium' => '7',
                  'large' => '7',
                  'xlarge' => '7',
            )),
        ))
    @endcomponent
@endforeach
