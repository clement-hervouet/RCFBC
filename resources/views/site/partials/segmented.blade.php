{{-- Sliding toggle replacing a short dropdown: "all" + the given choices (max 3 segments). --}}
<div class="seg" role="radiogroup">
    <input type="radio" name="{{ $name }}" id="{{ $name }}-all" value="" @checked(! $current)>
    <label for="{{ $name }}-all">{{ $all }}</label>
    @foreach ($choices as $value => $label)
        <input type="radio" name="{{ $name }}" id="{{ $name }}-{{ $value }}" value="{{ $value }}" @checked($current === $value)>
        <label for="{{ $name }}-{{ $value }}">{{ $label }}</label>
    @endforeach
</div>
