@extends('layout')
@section('title','Sign in')
@section('content')
<div class="entry">
<form class="form-signin card shadow-sm p-4" method="post" action="/login">@csrf
<b class="text-primary mb-3">WorldSkills</b>
<h1 class="h4 mb-4">Event Platform</h1>
@if($errors->any())<p class="text-danger">{{$errors->first()}}</p>@endif
<input class="form-control" type="email" name="email" placeholder="Email address" aria-label="Email address" value="{{old('email')}}" required autofocus>
<input class="form-control" type="password" name="password" placeholder="Password" aria-label="Password" required>
<button class="btn btn-primary btn-block mt-2">Sign in</button>
</form></div>
@endsection
