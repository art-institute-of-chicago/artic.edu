<section class="tipsy">
    @component('components.organisms._o-header-landing')
        @slot('headerMedia', $headerMedia)
    @endcomponent

    <h2 class="f-title">{{ $title }}</h2>
    <p class="f-intro">{{ $intro }}</p>
</section>
