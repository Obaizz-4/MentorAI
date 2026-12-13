@extends('complaints.layout')
@section('title', 'My Complaints')
@section('content')
    @include('complaints.partials.index_body', [
        'heroTitle' => 'Had a problem in a class?',
        'heroText'  => 'After any class you can pick the class of that day and file a complaint. An admin will investigate and you can follow the status here.',
    ])
@endsection