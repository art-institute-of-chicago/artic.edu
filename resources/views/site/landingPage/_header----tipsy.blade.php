<section class="tipsy">
    @component('components.organisms._o-header-landing')
        @slot('headerMedia', $headerMedia)
    @endcomponent

    <div class="{{$landingPageType}}-subnav">
        @include('components.molecules._m-auto-subnav', ['subnav' => $subnav])
    </div>

    <p class="f-intro">{{ $intro }}</p>

</section>
