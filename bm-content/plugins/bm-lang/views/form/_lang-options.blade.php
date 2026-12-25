@foreach ($languages as $language)
    <option value="{{ $language->code }}" @selected($currentLang == $language->code)>{{ $language->name }}</option>
@endforeach
