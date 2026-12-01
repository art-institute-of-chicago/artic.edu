@php
  // TEMP_TIPSY_EXHIBITION: fills the featured template while the page is current
  $featuredExhibition = \App\Models\LandingPage::tipsyExhibition('current');
  $featuredHero = $featuredExhibition?->imageFront('hero');
  $featuredUrl = $featuredExhibition ? route('pages.slug', ['slug' => $featuredExhibition->getSlug()]) : null;
@endphp
<nav
  class="g-header__nav-primary__container"
  aria-label="primary"
  data-behavior="primaryNavigation"
  data-api-url="{{ config('api.public_uri') }}"
>
  <a class="g-header__logo" aria-label="Art Institute of Chicago" href="/">
    <svg aria-hidden="true">
      <use xlink:href="#icon--logo--outline--80" />
      <use xlink:href="#icon--logo--outline--88" />
      <use xlink:href="#icon--logo--outline--92" />
    </svg>
  </a>
  <div class="g-header__nav-primary">
    <h2 class="sr-only" id="h-nav-primary-header">Primary Navigation</h2>
    <ul class="f-main-nav" aria-labelledby="h-nav-primary-header" role="menubar">
      @include('partials._navigation-list', [
        'role' => 'primary',
        'list' => $primaryNav,
        'eventCategory' => 'top-nav',
      ])
      <li class="u-show@small+">
        <button id="global-search-icon" data-behavior="globalSearchOpen" aria-label="Search site" role="menuitem">
          <svg class="icon--search--24" aria-hidden="true">
            <use xlink:href="#icon--search--24" />
          </svg>
        </button>
      </li>
    </ul>
  </div>
  <template id="menu-featured-exhibition"{!! $featuredExhibition ? ' data-tipsy-exhibition' : '' !!}>
    <a @if ($featuredUrl)href="{{ $featuredUrl }}" @endif>
      @if (!$featuredExhibition)
        <img aria-describedby="menu-featured-exhibition-title" alt="">
      @elseif ($featuredHero)
        @component('components.atoms._img')
          @slot('image', $featuredHero)
          @slot('dataAttributes', 'aria-describedby="menu-featured-exhibition-title"')
          @slot('settings', array(
            'srcset' => ImageHelpers::SRCSET_WIDTHS_SMALL,
            'sizes' => '240px',
          ))
        @endcomponent
      @endif
      <div class="description__container">
        <div class="supertitle">Featured Exhibition</div>
        <div id="menu-featured-exhibition-title" class="title">{{ $featuredExhibition?->title }}</div>
        <p class="cta">
          Learn more
          <svg aria-hidden="true" class="icon--arrow"><use xlink:href="#icon--arrow" /></svg>
        </p>
      </div>
    </a>
  </template>
</nav>
