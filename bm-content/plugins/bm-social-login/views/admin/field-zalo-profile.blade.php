<tr class="zalo_link" id="field-zalo_link">
    <th><label for="zalo_link">Zalo</label></th>
    <td>
        @if ($user['zalo_id'])
            <span class="text-success" data-id="{{ $user['zalo_id'] }}">Đã liên kết</span>
        @else
            <a href="{{ url('zalo-connect') }}" class="bm-btn">Liên kết Zalo</a>
        @endif
        <p class="bm-description">Liên kết tài khoản Zalo để đăng nhập nhanh hơn.</p>
    </td>
</tr>