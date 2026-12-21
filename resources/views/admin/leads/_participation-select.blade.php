<section class="card card-body">
    <label for="participation_id" class="label">Event & exhibitor <span class="text-red-500">*</span></label>
    <select id="participation_id" name="participation_id" class="input" required x-on:change="checkDuplicate">
        <option value="">Choose event and exhibitor…</option>
        @foreach ($options as $event => $stalls)
            <optgroup label="{{ $event }}">
                @foreach ($stalls as $id => $label)
                    <option value="{{ $id }}" @selected((int) old('participation_id', $selected) === (int) $id)>{{ $label }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>
    @error('participation_id')<p class="field-error">{{ $message }}</p>@enderror
</section>
