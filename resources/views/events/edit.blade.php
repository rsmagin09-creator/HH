@extends('layouts.app')

@section('content')
    <div class="border-bottom mb-3 pt-3 pb-2">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
            <h1 class="h2">{{ $event->name }}</h1>
        </div>
    </div>

    <form class="needs-validation" novalidate method="POST" action="{{ route('events.update', $event) }}">
        @csrf
        @method('PUT')
        @include('events._form', ['event' => $event])
        <hr class="mb-4">
        <button class="btn btn-primary" type="submit">Save event</button>
        <a href="{{ route('events.show', $event) }}" class="btn btn-link">Cancel</a>
    </form>
@endsection
