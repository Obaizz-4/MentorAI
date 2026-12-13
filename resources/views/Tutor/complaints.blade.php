@extends('complaints.layout')
@section('title', 'Complaints')
@section('content')
    @include('complaints.partials.index_body', [
        'heroTitle' => 'Had a problem with a student?',
        'heroText'  => 'After any class you can pick the class of that day and file a complaint against the student. Complaints filed against you also appear here.',
    ])
@endsection