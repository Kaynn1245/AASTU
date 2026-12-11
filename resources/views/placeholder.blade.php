@extends('layouts.app')

@section('title', $title . ' — ' . config('app.name'))

@section('content')
    <div class="page-simple">
        <h1>{{ $title }}</h1>
        <p>This page is built in a later stage.</p>
    </div>
@endsection