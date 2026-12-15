<tr>
    <th scope="row">
        <label for="lang">Ngôn ngữ</label>
    </th>
    <td>
        <select name="lang" id="lang" class="bm-form-control" onchange="changeLang(this.value)">
            <option value="vi" {{ $lang == 'vi' ? 'selected' : '' }}>Tiếng Việt</option>
            <option value="en" {{ $lang == 'en' ? 'selected' : '' }}>English</option>
            <option value="ja" {{ $lang == 'ja' ? 'selected' : '' }}>Tiếng Nhật</option>
            <option value="de" {{ $lang == 'de' ? 'selected' : '' }}>Tiếng Đức</option>
        </select>
    </td>
</tr>