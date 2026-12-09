@if (session('status'))
    <div class="alert alert-ok" role="status">
        @include('partial.icon', ['name' => 'check-circle'])
        <div class="alert-body">{{ session('status') }}</div>
    </div>
@endif
@if ($errors->any())
    <div class="alert alert-error" role="alert">
        @include('partial.icon', ['name' => 'alert-triangle'])
        <div class="alert-body">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    </div>
@endif
