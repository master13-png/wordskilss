@extends('layout')
@section('title', ($record?'Edit ':'Create new ').$kind)
@section('content')
@php
$rule=json_decode($record->special_validity??'null');
$fields=match($kind){
'event'=>['name'=>'text','slug'=>'text','date'=>'date'],
'channel'=>['name'=>'text'],
'room'=>['name'=>'text','channel_id'=>$channels,'capacity'=>'number'],
'ticket'=>['name'=>'text','cost'=>'number','validity'=>['none'=>'No restrictions','date'=>'Available until','amount'=>'Limited quantity'],'date'=>'date','amount'=>'number'],
'session'=>['title'=>'text','type'=>['talk'=>'Talk','workshop'=>'Workshop'],'speaker'=>'text','room_id'=>$rooms,'start'=>'datetime-local','end'=>'datetime-local','description'=>'textarea','cost'=>'number']
};
@endphp
<form method="post" class="card card-body shadow-sm editor">@csrf
@if($errors->any())
<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{$error}}</div>@endforeach</div>
@endif
@foreach($fields as $key=>$type)
@php
$value=old($key,$record->$key??($key==='validity'?($rule->type??'none'):($rule->$key??'')));
if($type==='datetime-local') $value=str_replace(' ','T',$value);
@endphp
<div class="form-group" data-field="{{$key}}">
<label for="{{$key}}">{{ucfirst(str_replace('_id','',$key))}}</label>
@if(!is_string($type))
<select class="form-control" id="{{$key}}" name="{{$key}}" required>
@forelse($type as $id=>$label)
<option value="{{$id}}" @selected((string)$id===(string)$value)>{{$label}}</option>
@empty<option value="">Create a {{str_replace('_id','',$key)}} first</option>@endforelse
</select>
@elseif($type==='textarea')
<textarea class="form-control" id="{{$key}}" name="{{$key}}" required>{{$value}}</textarea>
@else
<input class="form-control" type="{{$type}}" name="{{$key}}" id="{{$key}}" value="{{$value}}" step="{{$key==='cost'?'0.01':'1'}}" @required($kind!=='session'||$key!=='cost')>
@endif
</div>
@endforeach
<div><button class="btn btn-primary">Save {{$kind}}</button>
<a class="btn btn-link" href="/events{{$e?'/'.$e->id:''}}">Cancel</a></div>
</form>
<script>
function toggleField(key,visible){
 const field=document.getElementById(key)
 field.disabled=!visible
 field.closest('.form-group').hidden=!visible
}
function update(){
 const rule=document.getElementById('validity')
 if(rule) for(const key of ['date','amount']) toggleField(key,rule.value===key)
 const type=document.getElementById('type')
 if(type) toggleField('cost',type.value==='workshop')
}
document.addEventListener('change',update)
update()
</script>
@endsection
