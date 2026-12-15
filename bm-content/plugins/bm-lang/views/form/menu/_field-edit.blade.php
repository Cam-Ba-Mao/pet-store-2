<tr>
    <th scope="row">
        <label for="lang">Ngôn ngữ</label>
    </th>
    <td>
        <select name="lang" id="lang" class="bm-form-control">
            <option value="vi" {{ old('lang', $menu->lang ?? 'vi') == 'vi' ? 'selected' : '' }}>Tiếng Việt</option>
            <option value="en" {{ old('lang', $menu->lang ?? 'vi') == 'en' ? 'selected' : '' }}>English</option>
            <option value="ja" {{ old('lang', $menu->lang ?? 'vi') == 'ja' ? 'selected' : '' }}>Tiếng Nhật</option>
            <option value="de" {{ old('lang', $menu->lang ?? 'vi') == 'de' ? 'selected' : '' }}>Tiếng Đức</option>
        </select>
    </td>
</tr>