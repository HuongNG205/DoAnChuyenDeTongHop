{{--
  Ô tiêu đề cột có nút sắp xếp (mũi tên lên = tăng dần, mũi tên xuống = giảm dần).
  Tham số: $key (khóa sort, controller kiểm tra allowlist), $label.
  Tùy chọn: $sortDefault = [khóa, 'asc'|'desc'] để tô sáng cột đang sắp xếp mặc định (kế thừa từ view cha).
  Tùy chọn: $plain = true => chỉ hiển thị nhãn, không có nút sắp xếp (dùng cho danh sách không hỗ trợ sắp xếp).
  Giữ nguyên search / filter hiện tại, chỉ đổi sort, dir và đưa về trang 1.
--}}
@if (! empty($plain))
    <th>{{ $label }}</th>
@else
    @php
        $explicit = is_string(request('sort'));
        $curKey = $explicit ? request('sort') : ($sortDefault[0] ?? null);
        $curDir = $explicit ? \App\Support\ListParams::dir(request('dir')) : ($sortDefault[1] ?? null);
        $activeHere = $curKey === $key;
        $sortUrl = fn (string $dir) => request()->fullUrlWithQuery(['sort' => $key, 'dir' => $dir, 'page' => null]);
    @endphp
    <th @if ($activeHere) aria-sort="{{ $curDir === 'desc' ? 'descending' : 'ascending' }}" @endif>
        <span class="th-sort">
            <span>{{ $label }}</span>
            <span class="sort-btns">
                <a href="{{ $sortUrl('asc') }}" class="sort-btn {{ $activeHere && $curDir === 'asc' ? 'is-active' : '' }}"
                   title="Sắp xếp {{ $label }} tăng dần" aria-label="Sắp xếp {{ $label }} tăng dần">
                    @include('partial.icon', ['name' => 'chevron-up', 'size' => 12])
                </a>
                <a href="{{ $sortUrl('desc') }}" class="sort-btn {{ $activeHere && $curDir === 'desc' ? 'is-active' : '' }}"
                   title="Sắp xếp {{ $label }} giảm dần" aria-label="Sắp xếp {{ $label }} giảm dần">
                    @include('partial.icon', ['name' => 'chevron-down', 'size' => 12])
                </a>
            </span>
        </span>
    </th>
@endif
