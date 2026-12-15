<?php
    bm_enqueue_style(
        'font-awesome-core',
        bm_admin_directory_uri('html/dist/font-awesome/css/fontawesome.min.css'),
        true
    );

    bm_enqueue_style(
        'font-awesome-solid',
        bm_admin_directory_uri('html/dist/font-awesome/css/solid.min.css'),
        true
    );

    bm_enqueue_style(
        'font-awesome-regular',
        bm_admin_directory_uri('html/dist/font-awesome/css/regular.min.css'),
        true
    );

    bm_enqueue_style('comment', bm_admin_directory_uri('html/comment/comment-style.css'), true); 
?>
<div class="bm-comment">
    <div class="bm-comment__count"><?= $comments->count(); ?> <?= __('theme::comment.comment') ?></div>
    <div class="bm-comment__inner">
        <div class="bm-comment-form">
            <form action="<?= url('/bm-ajax') ?>" onsubmit="return BMVote.send(this)" method="POST">
                <input type="hidden" name="hvote" value="5">
                <input type="hidden" name="post_id" value="<?= $post_id ?>">
                <input type="hidden" name="post_slug" value="<?= $post_slug ?>">
                <input type="hidden" name="post_type" value="<?= $post_type ?>">
                <textarea name="content" cols="40" rows="5" required="1" id="comment-text" class="comment-form-control" placeholder="<?= __('theme::comment.placeholder_content') ?>"></textarea>
                <div class="bm-comment-form__info">
                    <div class="row01">
                        <div class="column box-gender">
                            <ul class="list-gender">
                                <li>
                                    <input type="radio" name="gender" value="male" checked="checked" id="g-male">
                                    <label for="g-male"><?= __('theme::comment.g_male') ?></label>					
                                </li>
                                <li>
                                    <input type="radio" name="gender" value="female" id="g-female">
                                    <label for="g-female"><?= __('theme::comment.g_female') ?></label>					
                                </li>
                            </ul>
                        </div>
                        <div class="column comment-name">
                            <input type="text" name="name" value="" required="1" id="comment-name" autocomplete="off" class="comment-form-control" placeholder="<?= __('theme::comment.placeholder_name') ?>">
                        </div>
                        <div class="column comment-phone">
                            <input type="text" name="phone" value="" id="comment-phone" class="comment-form-control" placeholder="<?= __('theme::comment.placeholder_phone') ?>">
                        </div>
                        <div class="column comment-email">
                            <input type="email" name="email" value="" id="comment-email" class="comment-form-control" placeholder="Email">
                        </div>
                        <div class="column comment-btn">
                            <button type="submit" class="bm-btn-submit"><?= __('theme::comment.submit') ?></button>
                        </div>
                    </div>
                    <div class="box-comment-vote">
                        <div class="comment-vote">
                            <div class="comment-vote__title"><?= __('theme::comment.rating') ?></div>
                            <div class="votes">
                                <i class="vote_1 active fa-solid fa-star" onmouseover="BMVote.vote(1, this)" title="<?= __('theme::comment.very_bad') ?>"></i>
                                <i class="vote_2 fa-regular fa-star" onmouseover="BMVote.vote(2, this)" title="<?= __('theme::comment.bad') ?>"></i>
                                <i class="vote_3 fa-regular fa-star" onmouseover="BMVote.vote(3, this)" title="<?= __('theme::comment.normal') ?>"></i>
                                <i class="vote_4 fa-regular fa-star" onmouseover="BMVote.vote(4, this)" title="<?= __('theme::comment.good') ?>"></i>
                                <i class="vote_5 fa-regular fa-star" onmouseover="BMVote.vote(5, this)" title="<?= __('theme::comment.very_good') ?>"></i>					
                            </div>
                            <div class="comment-vote__label"></div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <div class="bm-comment__list">
            <?php foreach($comments as $comment): ?>
            <div id="comment-<?= $comment->id; ?>" class="comment-item">
                <div class="comment-item__inner">
                    <div class="commentAvatar <?= $comment->user_role ?? 'guest'; ?>">
                        <div class="avatar" style="width:40px; height:40px;">
                            <span class="iconcom-user"><?= get_initials($comment->author); ?></span>
                        </div>
                    </div>
                    <div class="commentBody">
                        <div class="commentName">
                            <span class="name" onclick="BMVote.scrollTop(<?= $comment->id; ?>)"><?= $comment->author; ?></span>
                            <?php if($comment->hvote): ?>
                                <span class="star-wrap">
                                    <?php for($i=1; $i<=5; $i++): ?>
                                        <i class="fa fa-star<?= $i > $comment->hvote ? '-o' : '' ?>"></i>
                                   <?php endfor; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="commentText"><?= $comment->content ?></div>
                        <ul class="commentInfo">
                            <li class="commentReply cmt-link">
                                <span onclick="BMVote.reply(<?= $comment->id; ?>)"><?= __('theme::comment.reply') ?></span>
                            </li>
                            <!-- <li class="commentLike cmt-link">
                                <span onclick="BMVote.like(<?= $comment->id; ?>)">Thích</span>
                            </li> -->
                            <li class="commentDate last">
                                <span class="commentDate"><?= $comment->created_at->diffForHumans() ?></span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <?php if($comment->replies->count()): ?>
                <div class="comment-children">
                    <?php foreach($comment->replies as $reply): ?>
                        <?php get_template_part('template-parts/comment/reply', ['comment' => $reply]); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php
    bm_enqueue_script('comment', bm_admin_directory_uri('html/comment/comment-script.js'), true); 
?>