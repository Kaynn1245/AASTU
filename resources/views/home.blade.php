@extends('layouts.app')

@section('content')
    <a href="{{ route('collections.all') }}" class="hero" aria-label="Shop all products">
        <img src="{{ $heroUrl }}" alt="{{ config('app.name') }}">
    </a>
@endsection