<select class="bm-form-control" name="newcategory_parent" id="newcategory_parent">
    <option value="">— Chuyên mục hiện tại —</option>
    @foreach($categories as $cat)
        <option value="{{ $cat->id }}">{{ $cat->title }}</option>
    @endforeach
</select>
