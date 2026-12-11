@extends('layouts.app')

@section('title', $title . ' — ' . config('app.name'))

@section('content')
    <section class="page-head">
        <h1>{{ $title }}</h1>
        <p class="count">{{ $products->total() }} PRODUCTS</p>
    </section>

    <div class="toolbar">
        <div class="filters">
            <a href="{{ route('collections.all') }}" class="{{ !$category ? 'on' : '' }}">ALL</a>
            @foreach ($filters as $f)
                <a href="{{ route('collections.show', $f->slug) }}" class="{{ $category && $category->id === $f->id ? 'on' : '' }}">{{ strtoupper($f->name) }}</a>
            @endforeach
        </div>
        <form method="get" class="sort">
            <select name="sort" onchange="this.form.submit()" aria-label="Sort">
                <option value="newest" @selected($sort === 'newest')>NEWEST</option>
                <option value="price_asc" @selected($sort === 'price_asc')>PRICE: LOW TO HIGH</option>
                <option value="price_desc" @selected($sort === 'price_desc')>PRICE: HIGH TO LOW</option>
            </select>
        </form>
    </div>

    @if ($products->count())
        <div class="grid">
            @foreach ($products as $product)
                @include('partials.product-card')
            @endforeach
        </div>
        @include('partials.pager')
    @else
        <p class="empty">NO PRODUCTS IN THIS COLLECTION YET.</p>
    @endif
@endsection