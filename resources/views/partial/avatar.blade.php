{{--
  Avatar chữ cái đầu (tính từ tên, không cần dữ liệu mới).
  Tham số: $name, $size ('sm' | 'md' | 'lg', mặc định md), $tone (1-4 hoặc 'gold', mặc định 1)
--}}
@php
    $__parts = preg_split('/\s+/u', trim($name ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $__ini = $__parts
        ? mb_strtoupper(mb_substr($__parts[0], 0, 1) . (count($__parts) > 1 ? mb_substr(end($__parts), 0, 1) : ''))
        : '?';
    $__size = $size ?? 'md';
    $__tone = $tone ?? 1;
@endphp
<span class="avatar {{ $__size !== 'md' ? 'avatar-' . $__size : '' }} avatar-{{ $__tone }}" aria-hidden="true">{{ $__ini }}</span>
