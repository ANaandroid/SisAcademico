@props(['name', 'label', 'checked' => false])
<div class="col-12">
    <input type="hidden" name="{{ $name }}" value="0">
    <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" role="switch" id="{{ $name }}" name="{{ $name }}" value="1" @checked(old($name, $checked))>
        <label class="form-check-label" for="{{ $name }}">{{ $label }}</label>
    </div>
</div>
