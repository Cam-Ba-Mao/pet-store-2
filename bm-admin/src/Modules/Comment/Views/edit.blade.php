@extends('admin::layouts.admin_layout')
@section('title', 'Sửa bình luận')
@section('content')
    <div class="bm-admin-title"> 
        <h1>Sửa Bình luận</h1>
    </div>
    <div class="bm-admin-content">
        <form action="{{ admin_url(TAXONOMY, 'update', $comment->id) }}" method="POST">
            @csrf
            @method('PUT')
            <table class="bm-form-table">
                <tbody>
                    <tr>
                        <th scope="row">
                            <label for="name">Tác giả</label>				
                        </th>
                        <td>
                            <input type="text" name="name" value="{{ $comment->author ?? '' }}" id="name" class="bm-form-control regular-text" required="1">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="phone">Điện thoại</label>				
                        </th>
                        <td>
                            <input type="text" name="phone" value="{{ $comment->author_phone ?? '' }}" id="phone" class="bm-form-control regular-text">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="email">Email</label>				
                        </th>
                        <td>
                            <input type="email" name="email" value="{{ $comment->author_email ?? '' }}" id="email" class="bm-form-control regular-text">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="gender">Giới tính</label>				
                        </th>
                        <td>
                            <ul class="list-radio">
                                <li>
                                    <label>
                                        <input type="radio" name="gender" value="male" {{ $comment->author_gender == 'male' ? 'checked' : '' }}>
                                        Nam
                                    </label>
                                </li>
                                <li>
                                    <label>
                                        <input type="radio" name="gender" value="female" {{ $comment->author_gender == 'female' ? 'checked' : '' }}>
                                        Nữ
                                    </label>
                                </li>
                            </ul>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="mark">Điểm sao</label>				
                        </th>
                        <td>
                            <ul class="list-radio">
                                <li>
                                    <label>
                                        <input type="radio" name="mark" value="1" @checked($comment->hvote == 1)>
                                        1 
                                        <i class="fa fa-star"></i>
                                    </label>
                                </li>
                                <li>
                                    <label>
                                        <input type="radio" name="mark" value="2" @checked($comment->hvote == 2)>
                                        2 
                                        <i class="fa fa-star"></i>
                                    </label>
                                </li>
                                <li>
                                    <label>
                                        <input type="radio" name="mark" value="3" @checked($comment->hvote == 3)>
                                        3 
                                        <i class="fa fa-star"></i>
                                    </label>
                                </li>
                                <li>
                                    <label>
                                        <input type="radio" name="mark" value="4" @checked($comment->hvote == 4)>
                                        4 
                                        <i class="fa fa-star"></i>
                                    </label>
                                </li>
                                <li>
                                    <label>
                                        <input type="radio" name="mark" value="5" @checked($comment->hvote == 5)>
                                        5 <i class="fa fa-star"></i>
                                    </label>
                                </li>
                            </ul>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="date_post">Đã gửi vào lúc</label>				
                        </th>
                        <td>
                            <div class="field-date input-group">
                                <input type="text" name="date_post" value="{{ $comment->created_at }}" autocomplete="off" data-time="true" id="date_post" class="bm-form-control regular-text initDatepicker">
                                <label for="date_post" class="input-group-addon bg-gray">
                                    <i class="fa fa-calendar"></i>
                                </label>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label>
                                <i class="fa fa-commenting"></i> 
                                Phản hồi tới
                            </label>				
                        </th>
                        <td class="text-bold">
                            @if($item)
                                <a href="{{ admin_url($comment->post_type, 'edit', $item->id) }}">
                                    {{ $item->title }}
                                </a>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="content">Bình luận</label>				
                        </th>
                        <td>
                            <textarea name="content" cols="40" rows="10" id="editor-content" class="editor-note bm-form-control">{{ $comment->content }}</textarea>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="display">Được chấp nhận</label>				
                        </th>
                        <td>
                            <label class="switch">
                                <input type="checkbox" name="display" value="1" @checked($comment->status == 'approved') id="display">
                                <span class="slider round"></span>
                            </label>
                        </td>
                    </tr>
                </tbody>
            </table>
            
            <button type="submit" class="bm-btn-submit">Cập nhật</button>
        </form>
    </div>
@endsection