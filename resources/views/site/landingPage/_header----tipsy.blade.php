<section class="tipsy">
    @component('components.organisms._o-header-landing')
        @slot('headerMedia', $headerMedia)
    @endcomponent

    <h2 class="f-module-title-2 header-intro">{{ $intro }}</h2>

    <div class="{{$landingPageType}}-subnav">
        @include('components.molecules._m-auto-subnav', ['subnav' => $subnav])
    </div>

    <p class="f-headline-editorial header-description">{{ $description }}</p>

</section>
