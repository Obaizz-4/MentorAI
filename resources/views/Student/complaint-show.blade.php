@extends('complaints.layout')
@section('title', $complaint->complaint_no)
@section('content')
    @include('complaints.partials.show_body')
@endsection