@extends('layout')
@section('title','Manage events')
@section('actions')
<a class="btn btn-primary" href="/events/create">Create new event</a>
@endsection
@section('content')
<div class="row events">
@forelse($events as $event)
<div class="col-lg-4 col-sm-6 mb-4">
<a class="card card-body shadow-sm event h-100" href="/events/{{$event->id}}">
<time class="mb-2 text-primary">{{date('d M Y',strtotime($event->date))}}</time>
<h5 class="card-title">{{$event->name}}</h5>
<div class="mt-auto border-top pt-3">{{$event->count}} registrations</div>
</a></div>
@empty<p class="ml-3">No events yet.</p>@endforelse
</div>
@endsection
