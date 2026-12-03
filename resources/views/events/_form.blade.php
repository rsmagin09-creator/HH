{{-- общие поля формы события (создание и редактирование) --}}
<div class="row">
    <div class="col-12 col-lg-4 mb-3">
        <label for="inputName">Name</label>
        <input type="text" class="form-control @error('name') is-invalid @enderror" id="inputName" name="name"
               value="{{ old('name', $event->name ?? '') }}">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="row">
    <div class="col-12 col-lg-4 mb-3">
        <label for="inputSlug">Slug</label>
        <input type="text" class="form-control @error('slug') is-invalid @enderror" id="inputSlug" name="slug"
               value="{{ old('slug', $event->slug ?? '') }}">
        @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="row">
    <div class="col-12 col-lg-4 mb-3">
        <label for="inputDate">Date</label>
        <input type="text" class="form-control @error('date') is-invalid @enderror" id="inputDate" name="date"
               placeholder="yyyy-mm-dd" value="{{ old('date', $event->date ?? '') }}">
        @error('date')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
