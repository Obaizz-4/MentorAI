@extends('complaints.layout')
@section('title', 'Report a Class')
@section('content')
    @include('complaints.partials.create_form', [
        'heroTitle' => 'Report a class',
        'heroText'  => 'Select the day of the class where the student caused a problem. The student will be emailed and an admin will investigate.',
    ])
@endsection