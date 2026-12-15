<style>
    .comment-form-sub {
        width:100%;
        display:table;
        margin-top:5px;
        position:relative;
    }
</style>
<div class="comment-form-sub">
    <form action="<?= url('/bm-ajax') ?>" onsubmit="return BMVote.send(this)" method="POST">
        <input type="hidden" name="hvote" value="5">
        <input type="hidden" name="post_id" value="<?= $post_id ?>">
        <input type="hidden" name="post_slug" value="<?= $post_slug ?>">
        <input type="hidden" name="post_type" value="<?= $post_type ?>">
        <input type="hidden" name="parent_id" value="<?= $parent_id ?>">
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