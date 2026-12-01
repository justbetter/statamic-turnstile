<div
    data-jb-turnstile
    @foreach ($options as $option => $value)
        data-{{ Str::kebab($option) }}="{{ $value }}"
    @endforeach
></div>
