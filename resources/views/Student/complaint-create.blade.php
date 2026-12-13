@extends('complaints.layout')
@section('title', 'Report a Class')
@section('content')
    @include('complaints.partials.create_form', [
        'heroTitle' => 'Report a class',
        'heroText'  => 'Select the day of the class where the problem happened. The teacher will be emailed and an admin will investigate.',
    ])
@endsection