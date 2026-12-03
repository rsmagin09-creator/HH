@extends('layouts.app')

@section('content')
    @include('partials.event-header')

    <div class="mb-3 pt-3 pb-2">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
            <h2 class="h4">Create new ticket</h2>
        </div>
    </div>

    <form class="needs-validation" novalidate method="POST" action="{{ route('tickets.store', $event) }}">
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
                <label for="inputCost">Cost</label>
                <input type="number" step="0.01" class="form-control @error('cost') is-invalid @enderror" id="inputCost" name="cost" value="{{ old('cost', 0) }}">
                @error('cost')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-lg-4 mb-3">
                <label for="selectSpecialValidity">Special Validity</label>
                <select class="form-control @error('special_validity') is-invalid @enderror" id="selectSpecialValidity" name="special_validity">
                    <option value="" @selected(old('special_validity') == '')>None</option>
                    <option value="amount" @selected(old('special_validity') == 'amount')>Limited amount</option>
                    <option value="date" @selected(old('special_validity') == 'date')>Purchaseable till date</option>
                </select>
                @error('special_validity')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="row" id="rowAmount">
            <div class="col-12 col-lg-4 mb-3">
                <label for="inputAmount">Maximum amount of tickets to be sold</label>
                <input type="number" class="form-control @error('amount') is-invalid @enderror" id="inputAmount" name="amount" value="{{ old('amount', 0) }}">
                @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="row" id="rowValidTill">
            <div class="col-12 col-lg-4 mb-3">
                <label for="inputValidTill">Tickets can be sold until</label>
                <input type="text" class="form-control @error('valid_until') is-invalid @enderror" id="inputValidTill" name="valid_until"
                       placeholder="yyyy-mm-dd HH:MM" value="{{ old('valid_until') }}">
                @error('valid_until')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <hr class="mb-4">
        <button class="btn btn-primary" type="submit">Save ticket</button>
        <a href="{{ route('events.show', $event) }}" class="btn btn-link">Cancel</a>
    </form>
@endsection

@push('scripts')
<script>
    // показываем только поле, нужное для выбранного правила валидности
    (function () {
        var select = document.getElementById('selectSpecialValidity');
        function toggle() {
            document.getElementById('rowAmount').style.display = select.value === 'amount' ? '' : 'none';
            document.getElementById('rowValidTill').style.display = select.value === 'date' ? '' : 'none';
        }
        select.addEventListener('change', toggle);
        toggle();
    })();
</script>
@endpush
