<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') · Event Platform</title>
<link rel="stylesheet" href="/assets/css/bootstrap.css">
<link rel="stylesheet" href="/assets/css/custom.css">
<link rel="stylesheet" href="/platform.css">
</head><body>
@if(session('organizer'))
<nav class="navbar navbar-dark fixed-top flex-nowrap p-0 shadow-sm">
<a class="navbar-brand col-md-2 mr-0" href="/events">Event Platform</a>
<span class="navbar-organizer ml-auto">{{ session('name') }}</span>
<form class="mr-3" method="post" action="/logout">@csrf<button class="btn btn-sm btn-outline-light text-nowrap">Sign out</button></form>
</nav>
<aside class="col-md-2 d-none d-md-block sidebar bg-white">
<div class="sidebar-sticky"><a class="nav-link" href="/events">Manage events</a>
@if(isset($e))
<hr><a class="nav-link" href="/events/{{$e->id}}">{{$e->name}}</a>
<a class="nav-link" href="/events/{{$e->id}}/report">Room capacity</a>
@endif
</div></aside>
<main class="col-md-10 ml-auto px-4">
<header class="d-flex flex-wrap align-items-center justify-content-between my-4">
<h1 class="h2 mb-2">@yield('title')</h1>
<div>@yield('actions')</div></header>
@if(session('success'))<div class="alert alert-success">{{session('success')}}</div>@endif
@yield('content')
</main>
<script>window.addEventListener('pageshow',e=>{if(e.persisted)location.reload()})</script>
@else
@yield('content')
@endif
</body></html>
