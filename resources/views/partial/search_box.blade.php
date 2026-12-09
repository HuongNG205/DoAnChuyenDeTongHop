{{--
  Ô tìm kiếm dùng chung (header, đầu trang danh sách, hero trang chủ).
  Tham số: $action, $variant ('header' | 'page' | 'hero'), $name (mặc định q), $placeholder
--}}
@php
    $name = $name ?? 'q';
    $variant = $variant ?? 'page';
    $header = $variant === 'header';
    $hero = $variant === 'hero';
    // Trang danh sách: giữ lại bộ lọc và sắp xếp hiện tại khi tìm kiếm (bỏ q và page)
    $keep = ($header || $hero)
        ? collect()
        : collect(request()->except([$name, 'page']))->filter(fn ($v) => is_string($v) && $v !== '');
    $hasQuery = is_string(request($name)) && request($name) !== '';
@endphp
<form method="GET" action="{{ $action }}" role="search"
      class="search {{ $header ? '' : ($hero ? 'search-hero' : 'search-page') }}">
    @foreach ($keep as $k => $v)
        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
    @endforeach
    @include('partial.icon', ['name' => 'search', 'size' => 18])
    <input type="text" name="{{ $name }}" value="{{ request($name) }}"
           placeholder="{{ $placeholder ?? 'Tìm kiếm' }}" aria-label="Tìm kiếm">
    @if ($hero)
        <button type="submit" class="btn btn-accent btn-lg">Tìm kiếm</button>
    @elseif ($hasQuery)
        <a href="{{ $action . ($keep->isNotEmpty() ? '?' . http_build_query($keep->all()) : '') }}"
           class="search-clear" aria-label="Xóa tìm kiếm">@include('partial.icon', ['name' => 'circle-x', 'size' => 18])</a>
    @endif
</form>
