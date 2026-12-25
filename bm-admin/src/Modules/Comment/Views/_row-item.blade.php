<tr class="row-item {{ $comment->status == 'pending' ? 'unapproved' : '' }}" id="row_{{ $comment->id }}">
    <td class="column-checkbox">
        <input class="checkbox" type="checkbox" name="ids[]" value="{{ $comment->id }}">
    </td>
    <td class="column-author">
        <div class="avatar-author">
            <div class="avatar" style="width:40px; height:40px">
                @if($comment->user_id) 
                    <img src="{{ get_option('avatar_qtv') ? upload_url(get_option('avatar_qtv')) : upload_url('no-thumbnail.png') }}" width="{{ get_option('avatar_width', 50) }}" height="{{ get_option('avatar_height', 50) }}" alt="">
                @else
                <span><?= get_initials($comment->author); ?></span>
                @endif
            </div>
            <ul class="info-title">
                <li>
                    <div class="title-link-edit">
                        {{ $comment->author }} 
                        @if($comment->user_id) 
                            <span class="post-state">Quản trị viên</span>
                        @else
                        <?php if($comment->hvote): ?>
                            <?php for($i=1; $i<=5; $i++): ?>
                                <i class="fa fa-star<?= $i > $comment->hvote ? '-o' : '' ?>"></i>
                            <?php endfor; ?>
                        <?php endif; ?>
                        @endif
                    </div>
                </li>
                <li>
                    <a href="mailto:{{ $comment->author_email }}">{{ $comment->author_email }}</a>
                </li>
                <li>
                    <a href="https://dienmaytonghop.com/ws-admin/?mod=comment&amp;keyword=103.89.86.190" class="noteField">{{ $comment->author_IP }}</a>
                </li>
            </ul>
        </div>
    </td>
    <td class="column-content">
        @if(!empty($comment->parent))
            <p>Trả lời tới 
                <a href="#" target="_blank">{{ $comment->parent->author }}</a>.
            </p>
        @endif
        {{ html_entity_decode(strip_tags($comment->content)) }}
        <div class="row-actions">
            <ul>
                @switch($comment->status)
                    @case('pending')
                        {{-- Chưa duyệt --}}
                        <li>
                            <a href="{{ admin_url('comment', 'action', ['do' => 'approved', 'id' => $comment->id]) }}" 
                            class="row-action row-action-approved" style="color:#007017">
                            Chấp nhận
                            </a>
                        </li>
                        <li>
                            <a href="{{ admin_url('comment', 'action', ['do' => 'replyto', 'id' => $comment->id]) }}" 
                            class="row-action row-action-replyto">
                            Trả lời
                            </a>
                        </li>
                        <li>
                            <a href="{{ admin_url('comment', 'action', ['do' => 'editjs', 'id' => $comment->id]) }}" 
                            class="row-action row-action-editjs">
                            Sửa nhanh
                            </a>
                        </li>
                        <li>
                            <a href="{{ admin_url(TAXONOMY, 'edit', $comment->id) }}" 
                            class="row-action row-action-edit">
                            Chỉnh sửa
                            </a>
                        </li>
                        <li>
                            <a href="{{ admin_url('comment', 'action', ['do' => 'spam', 'id' => $comment->id]) }}" 
                            class="row-action row-action-spam" style="color:#dc3232">
                            Spam
                            </a>
                        </li>
                        @break

                    @case('approved')
                        {{-- Đã duyệt --}}
                        <li>
                            <a href="{{ admin_url('comment', 'action', ['do' => 'unapproved', 'id' => $comment->id]) }}" 
                            class="row-action row-action-unapproved" style="color:#996800">
                            Không duyệt
                            </a>
                        </li>
                        <li>
                            <a href="{{ admin_url('comment', 'action', ['do' => 'replyto', 'id' => $comment->id]) }}" 
                            class="row-action row-action-replyto">
                            Trả lời
                            </a>
                        </li>
                        <li>
                            <a href="{{ admin_url('comment', 'action', ['do' => 'editjs', 'id' => $comment->id]) }}" 
                            class="row-action row-action-editjs">
                            Sửa nhanh
                            </a>
                        </li>
                        <li>
                            <a href="{{ admin_url(TAXONOMY, 'edit', $comment->id) }}" 
                            class="row-action row-action-edit">
                            Chỉnh sửa
                            </a>
                        </li>
                        <li>
                            <a href="{{ admin_url('comment', 'action', ['do' => 'spam', 'id' => $comment->id]) }}" 
                            class="row-action row-action-spam" style="color:#dc3232">
                            Spam
                            </a>
                        </li>
                        @break

                    @case('spam')
                        {{-- Bình luận rác --}}
                        <li>
                            <a href="{{ admin_url('comment', 'action', ['do' => 'approved', 'id' => $comment->id]) }}" 
                            class="row-action row-action-approved" style="color:#007017">
                            Không phải bình luận rác
                            </a>
                        </li>
                        @break
                @endswitch

                {{-- Luôn có nút xóa --}}
                <li>
                    <a href="{{ admin_url('comment', 'action', ['do' => 'delete', 'id' => $comment->id]) }}" 
                    class="row-action row-action-delete">
                    Xóa
                    </a>
                </li>
            </ul>
        </div>
    </td>
    <td class="column-post_id">
        <div>
            <a href="{{ admin_url('post', 'edit', $comment->post->id) }}" class="title-link-edit">
                {{ $comment->post->title }}
            </a>
            <a href="{{ get_post_link($comment->post->id) }}" target="_blank" class="comments-view-item-link">
                Xem bài viết
            </a>
            @if($comment->comment_count)
            <a href="#" class="comment-count-approved">{{ $comment->comment_count }}</a>
            @endif
            @if($comment->comment_pending_count)
                <a href="#" class="comment-count-moderated">{{ $comment->comment_pending_count }}</a>
            @endif
        </div>
    </td>
    <td class="column-created_at">
        @php
            $datetime = format_datetime_locale($comment->created_at);
        @endphp
        <a href="{{ get_post_link($comment->post->id).'#comment-'.$comment->id }}" target="_blank">
           {{ $datetime['date'] }}<br>
            {{ $datetime['time'] }}
        </a>
    </td>
</tr>