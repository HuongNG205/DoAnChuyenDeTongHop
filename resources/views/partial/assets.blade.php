{{-- Phông chữ và file CSS thuần (public/css/app.css). Icon là SVG nội tuyến (partial.icon) nên không cần Font Awesome. --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Alfa+Slab+One&family=Be+Vietnam+Pro:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
{{-- ?v=... để trình duyệt / Cloudflare tải lại CSS mỗi khi file thay đổi --}}
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
