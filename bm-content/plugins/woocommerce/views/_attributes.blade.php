@if(isset($attributes))
@foreach ($attributes as $attribute)
    <tr>
        <th scope="row">
            <label for="name-{{ $attribute->id }}">{{ $attribute->label }}</label>
        </th>
        <td>
            <select id="name-{{ $attribute->id }}" name="attributes[{{ $attribute->id }}][]" class="bm-form-control" multiple="multiple" style="width: 100%" data-placeholder="Chọn {{ strtolower($attribute->label) }}">
                <option disabled>{{ 'Chọn ' . strtolower($attribute->label) }}</option>
                @foreach ($attribute->values as $value)
                    <option value="{{ $value->id }}"
                        @if(isset($product) && $product->attributeValues->contains('id', $value->id)) selected @endif>
                        {{ $value->value }}
                    </option>
                @endforeach
            </select>
        </td>
    </tr>
@endforeach
@endif