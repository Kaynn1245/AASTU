@extends('layouts.app')

@section('title', 'Search — ' . config('app.name'))

@section('content')
    <section class="page-head">
        <h1>SEARCH</h1>
        <form action="{{ route('search') }}" method="get" class="search-inline">
            <input type="search" name="q" value="{{ $term }}" placeholder="SEARCH PRODUCTS" autocomplete="off">
            <button type="submit">GO</button>
        </form>
    </section>

    @if ($products === null)
        <p class="empty">TYPE A PRODUCT NAME, CATEGORY OR KEYWORD.</p>
    @elseif ($products->count())
        <p class="count center">{{ $products->total() }} RESULTS FOR "{{ strtoupper($term) }}"</p>
        <div class="grid">
            @foreach ($products as $product)
                @include('partials.product-card')
            @endforeach
        </div>
        @include('partials.pager')
    @else
        <p class="empty">NO RESULTS FOR "{{ strtoupper($term) }}". TRY ANOTHER WORD OR <a href="{{ route('collections.all') }}" class="ul">BROWSE ALL PRODUCTS</a>.</p>
    @endif
@endsection