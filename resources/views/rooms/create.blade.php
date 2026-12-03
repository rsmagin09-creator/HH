@extends('layouts.app')

@section('content')
    @include('partials.event-header')

    <div class="mb-3 pt-3 pb-2">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
            <h2 class="h4">Create new room</h2>
        </div>
    </div>

    <form class="needs-validation" novalidate method="POST" action="{{ route('rooms.store', $event) }}">
        @csrf
        <div class="row">
            <div class="col-12 col-lg-4 mb-3">
                <label for="inputName">Name</label>
                <input type="text" class="form-control @error('name') is-invalid @enderror" id="inputName" name="name" value="{{ old('name') }}">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-lg-4 mb-3">
                <label for="selectChannel">Channel</label>
                <select class="form-control @error('channel') is-invalid @enderror" id="selectChannel" name="channel">
                    @foreach($channels as $c)
                        <option value="{{ $c->id }}" @selected((string) old('channel') === (string) $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
                @error('channel')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-lg-4 mb-3">
                <label for="inputCapacity">Capacity</label>
                <input type="number" class="form-control @error('capacity') is-invalid @enderror" id="inputCapacity" name="capacity" value="{{ old('capacity') }}">
                @error('capacity')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <hr class="mb-4">
        <button class="btn btn-primary" type="submit">Save room</button>
        <a href="{{ route('events.show', $event) }}" class="btn btn-link">Cancel</a>
    </form>
@endsection
