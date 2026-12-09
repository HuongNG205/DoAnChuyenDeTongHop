{{-- Hiển thị sao (SVG). Tham số: $stars (0 - 5, hỗ trợ nửa sao) --}}
@php $s = (float) ($stars ?? 0); @endphp
<span class="stars" title="{{ $s }}/5" role="img" aria-label="{{ $s }} trên 5 sao">
    @for ($i = 1; $i <= 5; $i++)
        @if ($s >= $i)
            <span class="star star-on">@include('partial.icon', ['name' => 'star', 'size' => 16])</span>
        @elseif ($s >= $i - 0.5)
            <span class="star star-off">
                @include('partial.icon', ['name' => 'star', 'size' => 16])
                <span class="star-half-fill">@include('partial.icon', ['name' => 'star', 'size' => 16])</span>
            </span>
        @else
            <span class="star star-off">@include('partial.icon', ['name' => 'star', 'size' => 16])</span>
        @endif
    @endfor
</span>
