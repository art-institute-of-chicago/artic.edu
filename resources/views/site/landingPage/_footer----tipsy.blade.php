<div class="o-landingpage__prefooter o-blocks tipsy {!! $item->variation !!}">
    @if ($item->blocks->contains('editor_name', 'events'))
        <div class="events-section" id="events-section">
            {!! $item->renderNamedBlocks('events') !!}
        </div>
    @endif

    @if ($item->blocks->contains('editor_name', 'membership'))
        <div class="o-landingpage__membership" id="membership">{!! $item->renderNamedBlocks('membership') !!}</div>
    @endif
    <div class="faqs-section">
        <div class="faqs-heading">
            <h3 id="faqs" class="title f-module-title-2">{{ $faqs_heading }}</h3>
            <a href="{{ $faqs_link ?? null}}">
                <h3 class="f-link">{{ $faqs_link_label ?? null }}
                    <svg class='icon--arrow'>
                        <use xlink:href='#icon--arrow'></use>
                    </svg>
                </h3>
            </a>
        </div>
        <div class="o-accordion faqs" data-behavior="accordion">
            @foreach ($faqs as $faq)
                <h3><button id="{{ StringHelpers::getUtf8Slug($faq->question) }}"
                        class="o-accordion__trigger {{ $titleFont ?? 'f-list-3' }}" tabindex="0" {!! (isset($item['gtmAttributes'])) ? ' ' . $item['gtmAttributes'] . '' : '' !!}
                        aria-expanded="{{ (isset($item['active']) and $item['active']) ? 'true' : 'false' }}">
                        {!! $faq->question !!}
                        <span class="o-accordion__trigger-icon">
                            <svg class="icon--plus">
                                <use xlink:href="#icon--plus" />
                            </svg>
                            <svg class="icon--minus">
                                <use xlink:href="#icon--minus" />
                            </svg>
                        </span>
                    </button></h3>
                <div id="panel_{{ StringHelpers::getUtf8Slug($faq->question) }}" class="o-accordion__panel"
                    aria-labelledby="{{ StringHelpers::getUtf8Slug($faq['question']) }}">
                    <div class="o-accordion__panel-content o-blocks">
                        @component('components.blocks._text')
                        @slot('font', 'f-body')
                        {!! SmartyPants::defaultTransform($faq->answer) !!}
                        @endcomponent
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    @if ($item->blocks->contains('editor_name', 'disclaimer'))
        <div class="o-landingpage__disclaimer">{!! $item->renderNamedBlocks('disclaimer') !!}</div>
    @endif
</div>
