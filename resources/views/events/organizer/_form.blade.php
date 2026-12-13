@php($isEdit = $event->exists)

<form action="{{ $isEdit ? route('organizer.events.update', $event) : route('organizer.events.store') }}"
      method="post" novalidate>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="mb-3">
        <label for="title" class="form-label">Title</label>
        <input type="text" id="title" name="title" value="{{ old('title', $event->title) }}"
               class="form-control @error('title') is-invalid @enderror">
        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3">
        <label for="description" class="form-label">Description</label>
        <textarea id="description" name="description" rows="4"
                  class="form-control @error('description') is-invalid @enderror">{{ old('description', $event->description) }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="row">
        <div class="col-12 col-md-6 mb-3">
            <label for="starts_at" class="form-label">Starts at</label>
            <input type="datetime-local" id="starts_at" name="starts_at"
                   value="{{ old('starts_at', $event->starts_at?->format('Y-m-d\TH:i')) }}"
                   class="form-control @error('starts_at') is-invalid @enderror">
            @error('starts_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-12 col-md-6 mb-3">
            <label for="venue" class="form-label">Venue</label>
            <input type="text" id="venue" name="venue" value="{{ old('venue', $event->venue) }}"
                   class="form-control @error('venue') is-invalid @enderror">
            @error('venue')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="row">
        <div class="col-12 col-md-6 mb-3">
            <label for="capacity" class="form-label">Capacity</label>
            <input type="number" id="capacity" name="capacity" min="1"
                   value="{{ old('capacity', $event->capacity) }}"
                   class="form-control @error('capacity') is-invalid @enderror">
            @if ($isEdit)
                <div class="form-text">Seats already taken: {{ $event->seats_taken }}</div>
            @endif
            @error('capacity')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-12 col-md-6 mb-3">
            <label for="status" class="form-label">Status</label>
            <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(old('status', $event->status) === $status)>
                        {{ ucfirst($status) }}
                    </option>
                @endforeach
            </select>
            @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="col-12 col-md-6 mb-4">
        <label for="category" class="form-label">Category</label>
            <select name="category" class="form-select" required>
                @foreach (\App\Models\Event::CATEGORIES as $c)
                    <option value="{{ $c }}" @selected(old('category', $event->category ?? '') === $c)>{{ $c }}</option>
                @endforeach
            @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </select>
        </div>
    </div>

    <button type="submit" class="btn btn-brand">{{ $isEdit ? 'Save changes' : 'Create event' }}</button>
    <a href="{{ route('organizer.events.index') }}" class="btn btn-link">Cancel</a>
</form>