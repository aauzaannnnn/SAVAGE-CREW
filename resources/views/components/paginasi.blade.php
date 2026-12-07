@if ($paginator->hasPages())
<ul class="paginasi">
    @if ($paginator->onFirstPage())
        <li class="nonaktif"><span><x-icon name="chevron-left" style="width:14px" /></span></li>
    @else
        <li><a href="{{ $paginator->previousPageUrl() }}"><x-icon name="chevron-left" style="width:14px" /></a></li>
    @endif
    @foreach ($elements as $element)
        @if (is_string($element))
            <li class="nonaktif"><span>{{ $element }}</span></li>
        @endif
        @if (is_array($element))
            @foreach ($element as $page => $url)
                @if ($page == $paginator->currentPage())
                    <li class="aktif"><span>{{ $page }}</span></li>
                @else
                    <li><a href="{{ $url }}">{{ $page }}</a></li>
                @endif
            @endforeach
        @endif
    @endforeach
    @if ($paginator->hasMorePages())
        <li><a href="{{ $paginator->nextPageUrl() }}"><x-icon name="chevron-right" style="width:14px" /></a></li>
    @else
        <li class="nonaktif"><span><x-icon name="chevron-right" style="width:14px" /></span></li>
    @endif
</ul>
@endif
