@extends('admin.layout')
@section('title', 'Admin sign in')
@section('content')
    <form class="request-form admin-form" method="post" action="{{ route('admin.login') }}">
        @csrf
        <label>Email address<input name="email" type="email" value="{{ old('email') }}" autocomplete="username" required></label>
        <label>Password<input name="password" type="password" autocomplete="current-password" required></label>
        <button class="button">Sign in</button>
    </form>
@endsection
