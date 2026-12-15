@extends('layout')
@section('title', $e->name)
@section('actions')
<a class="btn btn-outline-primary" href="/events/{{$e->id}}/report">Room capacity</a>
<a class="btn btn-primary" href="/events/{{$e->id}}/edit">Edit event</a>
@endsection
@section('content')
<p>{{$e->date}} · {{$e->slug}}</p>
@foreach($groups as $kind=>$rows)
<section class="card mb-4 shadow-sm">
<div class="card-body d-flex justify-content-between align-items-center">
<h2 class="h5 mb-0">{{ucfirst($kind)}}s</h2>
<a class="btn btn-sm btn-outline-primary" href="/events/{{$e->id}}/{{$kind}}/create">Create new {{$kind}}</a>
</div>
@forelse($rows as $row)
<div class="px-3 py-3 border-top d-flex flex-wrap justify-content-between">
<a href="/events/{{$e->id}}/{{$kind}}/{{$row->id}}">{{$row->title??$row->name}}</a>
<span>
@if($kind==='ticket')
{{number_format($row->cost,2)}} • {{$row->description??'Standard'}} • {{$row->available?'Available':'Unavailable'}}
@elseif($kind==='room')
{{$groups['channel'][$row->channel_id]->name}} • Capacity {{$row->capacity}}
@elseif($kind==='session')
{{$row->type}} • {{$row->speaker}} • {{$groups['room'][$row->room_id]->name}} • {{$row->start}} – {{$row->end}}
@endif
</span></div>
@empty<p class="px-3 text-muted">No {{$kind}}s yet.</p>@endforelse
</section>
@endforeach
@endsection
