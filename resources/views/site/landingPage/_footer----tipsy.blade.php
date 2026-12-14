<div class="o-landingpage__prefooter o-blocks">
    @if ($item->blocks->contains('editor_name', 'events'))
        <div class="events-section" id="events-section">
            {!! $item->renderNamedBlocks('events') !!}
        </div>
    @endif

    @if ($item->blocks->contains('editor_name', 'membership'))
        <div class="o-landingpage__membership" id="membership">{!! $item->renderNamedBlocks('membership') !!}</div>
    @endif
</div>
