<section class="tipsy">
    @component('components.organisms._o-header-landing', [
        'headerImageSettings' => [
            'srcset' => ImageHelpers::SRCSET_WIDTHS_XLARGE,
            'sizes' => '100vw',
            'auto' => 'format',
        ],
    ])
        @slot('headerMedia', $headerMedia)
    @endcomponent

    @if($intro)
        <h2 class="f-module-title-2 header-intro">{{ $intro }}</h2>
    @endif

    <div class="{{$landingPageType}}-subnav">
        @if(isset($menuItems) && $menuItems->isNotEmpty())
            <ul>
                @foreach($menuItems as $menuItem)
                    <li class="m-links-bar__item"><a class="m-links-bar__item-trigger f-link" href="{{ $menuItem->link }}">{{ $menuItem->label }}</a></li>
                @endforeach
            </ul>
        @else
            @include('components.molecules._m-auto-subnav', ['subnav' => $subnav])
        @endif
    </div>

    <p class="f-headline-editorial header-description">{{ $description }}</p>

</section>
