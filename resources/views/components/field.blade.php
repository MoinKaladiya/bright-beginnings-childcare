@props(['name', 'label', 'value' => '', 'type' => 'text', 'required' => false])
<div class="mb-3">
    <label class="form-label" for="{{ $name }}">{{ $label }}@if ($required)
            <span class="requiredMark"> *</span>
        @endif
    </label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        value="{{ $type === 'password' ? '' : old($name, $value) }}"
        {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }} @required($required)
        @if ($errors->has($name)) aria-describedby="{{ $name }}Error" aria-invalid="true" @endif>
    @error($name)
        <div class="invalid-feedback" id="{{ $name }}Error">{{ $message }}</div>
    @enderror
</div>
