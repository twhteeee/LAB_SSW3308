@if (session('success'))
    <div class="alert alert-success" role="alert">{{ session('success') }}</div>
@endif

@error('registration')
    <div class="alert alert-danger" role="alert">{{ $message }}</div>
@enderror