<div id="comment-<?= $comment->id; ?>" class="comment-item">
    <div class="comment-item__inner">
        <div class="commentAvatar qtv">
            <div class="avatar" style="width:40px; height:40px;)">
                <?php if($comment->user_id): ?>
                    <img src="<?= get_option('avatar_qtv') ? upload_url(get_option('avatar_qtv')) : upload_url('no-thumbnail.png') ?>" width="<?= get_option('avatar_width', 50) ?>" height="<?= get_option('avatar_height', 50) ?>" alt="">
                <?php else: ?>
                <span class="iconcom-user"><?= get_initials($comment->author); ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="commentBody">
            <div class="commentName">
                <span class="name" onclick="BMVote.scrollTop(<?= $comment->id; ?>)"><?= $comment->author; ?></span>
                <?php if($comment->user_id): ?>
                <span class="qtv"><?= __('theme::comment.administrator') ?></span>
                <?php endif; ?>
            </div>
            <div class="commentText"><?= $comment->content; ?></div>
            <ul class="commentInfo">
                <li class="commentReply cmt-link">
                    <span onclick="BMVote.reply(<?= $comment->id; ?>)"><?= __('theme::comment.reply') ?></span>
                </li>
            </ul>
        </div>
    </div>
</div>