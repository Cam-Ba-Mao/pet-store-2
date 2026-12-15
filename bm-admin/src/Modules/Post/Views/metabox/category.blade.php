<div class="metabox" id="post-category">
    <div class="metabox__header">
        <h3>{{ __('post::category.Chuyên mục') }}</h3>
        <div class="metabox__actions">
            <div class="metabox__btn down"></div>
        </div>
    </div>
    <div class="metabox__inside">
        <div class="div-select">
            <input type="hidden" name="cat_id" value="0">
            @php
                if (!isset($categories)) {
                    $currentPost = isset($post) ? $post : (isset($object) ? $object : null);
                    $postId = (is_object($currentPost) && isset($currentPost->id)) ? $currentPost->id : null;

                    // Gọi chung một hook duy nhất, truyền kèm $postId (nếu có)
                    $categories = apply_filters('post_categories_select', \BmAdmin\Modules\Post\Models\PostCategoryModel::all(), $postId);
                }

                if (!function_exists('buildTree')) {
                    function buildTree($categories, $parentId = 0) {
                        return $categories->filter(function($cat) use ($parentId) {
                            return $cat->parent_id == $parentId;
                        })->map(function($cat) use ($categories) {
                            $cat->children = buildTree($categories, $cat->id);
                            return $cat;
                        });
                    }
                }

                $categoryTree = buildTree($categories);
                
                // Tạo một instance giả lập nếu là trang create để tránh lỗi quan hệ
                $currentPost = isset($post) ? $post : (isset($object) ? $object : null);
                if (!$currentPost || is_object($currentPost) && get_class($currentPost) === 'stdClass') {
                    $currentPost = new \BmAdmin\Modules\Post\Models\PostModel();
                }
            @endphp

            <ul class="ul-select">
                @foreach($categoryTree as $cat)
                    @include('post::partials._category_item', ['cat' => $cat, 'post' => $currentPost])
                @endforeach
            </ul>
        </div>
        <div class="ws-hidden-children" id="category-adder">
            <a class="taxonomy-add-new" id="category-add-toggle">+ {{ __('post::category.Thêm chuyên mục') }}</a>
            <div class="category-add ws-hidden-child" id="category-add">
                <input type="text" class="bm-form-control" name="newcategory">
                <select class="bm-form-control" name="newcategory_parent" id="newcategory_parent">
                    <option value="" selected="selected">- {{ __('post::category.Chuyên mục hiện tại') }} -</option>
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->title}}</option>
                    @endforeach
                </select>
                <input class="bm-btn" id="category-add-submit" type="button" value="{{ __('post::category.Thêm chuyên mục') }}">
            </div>
        </div>
    </div>
</div>