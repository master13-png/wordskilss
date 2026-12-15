@extends('layout')
@section('title','Room capacity')
@section('actions')
<a href="/events/{{$e->id}}">{{$e->name}}</a>
@endsection
@section('content')
<section class="card card-body">
<p><b class="text-primary">Capacity</b> · <b class="text-success">Attendees</b> · <b class="text-danger">Over capacity</b></p>
<div class="chart">
<div class="scale"><span>{{$max}}</span><span>{{round($max/2,1)}}</span><span>0</span></div>
@foreach($sessions as $s)
<div class="group">
<div class="bars">
@foreach([$s->room->capacity,$s->count] as $n)
<div class="bar bg-{{$loop->first?'primary':($n>$s->room->capacity?'danger':'success')}}" style="height:{{100*$n/$max}}%"><b>{{$n}}</b></div>
@endforeach
</div>
<strong>{{$s->title}}</strong><br>{{$s->room->name}}
</div>
@endforeach
</div>
</section>
@endsection
