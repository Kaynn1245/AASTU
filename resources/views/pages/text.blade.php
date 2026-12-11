@extends('layouts.app')

@section('title', $title . ' — ' . config('app.name'))

@section('content')
    <div class="page-simple text-page">
        <h1>{{ $title }}</h1>
        @foreach ($lines as $line)<p>{{ $line }}</p>@endforeach
    </div>
@endsection