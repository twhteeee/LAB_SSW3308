@extends('layouts.app')
@section('title', 'Login')

@section('content')
<div class="row justify-content-center">
  <div class="col-12 col-md-6 col-lg-4">
    <h1 class="h3 mb-3">Login</h1>
    <form method="post" action="{{ route('login.store') }}">
      @csrf
      <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}"
               class="form-control @error('email') is-invalid @enderror" autocomplete="username" required>
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
      </div>
      <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input id="password" name="password" type="password" class="form-control"
               autocomplete="current-password" required>
      </div>
      <button class="btn btn-brand">Login</button>
    </form>
  </div>
</div>
@endsection