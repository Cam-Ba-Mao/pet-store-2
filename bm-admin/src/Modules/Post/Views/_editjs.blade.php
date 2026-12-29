<tr id="editjs" class="inline-edit-row">
	<td colspan="8">
		<div class="editjs-inner">
			<div id="editjs-container" class="colspanchange">
				<div class="inline-edit-col-left">
					<span id="editjs-head" class="editjs-head">Sửa nhanh</span>
					<div class="edithead">
						<div class="inside inline-edit-title">
							<label for="new_title">Tiêu đề</label>
                            <input type="text" name="new_title" value="{{ $post->title ?? "" }}" required="1" id="new_title" class="bm-form-control">
						</div>
						<div class="inside inline-edit-slug">
							<label for="new_slug">Đường dẫn</label>							
                            <input type="text" name="new_slug" value="{{ $post->slug ?? '' }}" id="new_slug" class="bm-form-control">
						</div>
						<div class="inside inline-edit-author">
							<label for="new_author">Tác giả</label>							
                            <select name="new_author" id="new_author" class="bm-form-control">
								@foreach($users as $user)
									<option value="{{ $user->id }}"
										{{ (isset($post) && $post->user_id == $user->id) ? 'selected' : '' }}>
										{{ $user->display_name }} ({{ $user->user_login }})
									</option>
								@endforeach
                            </select>
						</div>
					</div>
				</div>
				<div class="inline-edit-col-center">
                    <span class="editjs-head">Chuyên mục</span>
                    <div class="edithead">
                        <div class="inside inside-cats">
                            <div class="div-select">
                                <input type="hidden" name="cat_id" value="0">
                                @php
                                    // Chuyển categories sang dạng cây
                                    function buildTree($categories, $parentId = 0) {
                                        return $categories->filter(function($cat) use ($parentId) {
                                            return $cat->parent_id == $parentId;
                                        })->map(function($cat) use ($categories) {
                                            $cat->children = buildTree($categories, $cat->id);
                                            return $cat;
                                        });
                                    }

                                    // Tạo cây từ collection ban đầu
                                    $categoryTree = buildTree($categories);
                                @endphp

                                <ul class="ul-select">
                                    @foreach($categoryTree as $cat)
                                        @include('post::partials._category_item', ['cat' => $cat, 'post' => $post])
                                    @endforeach
                                </ul>
                            </div>							
                        </div>
                    </div>
				</div>
				<div class="inline-edit-col-right">
					<span class="editjs-head">Thẻ</span>
					<div class="edithead">
						<div class="inside">
							<div class="inline-edit-tags-wrap">
								<textarea name="new_tags" cols="40" rows="2" id="new_tags" class="bm-form-control" style="height: 63px; overflow: hidden;">{{ $post->tags->pluck('title')->implode(', ') }}</textarea>
								<p class="bm-description">Phân cách nhau bởi dấu phẩy (,).</p>							
                            </div>
						</div>
						<div class="inside inside-group">
							<div class="inside inside-status">
								<label for="new_post_status">Trạng thái</label>								
                                <select name="new_post_status" id="new_post_status" class="bm-form-control">
									@foreach(\BmAdmin\Core\Services\PostPolicy::statuses(TAXONOMY) as $value => $label)
                                    @continue($value === 'future' && $post->status !== 'future') {{-- Sửa nhanh không có ô ngày để hẹn giờ --}}
                                    <option value="{{ $value }}" {{ $post->status === $value ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
							</div>
							<div class="inside inside-focus">
								<label class="td-label">
									<input type="checkbox" name="new_focus" value="1">
									<span>Dán bài này lên đầu</span>
								</label>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div id="editjs-submit" class="submit">
				<p class="editjs-submit-buttons">
					<button type="button" class="bm-btn-submit btn-submit">
						<span id="editjs-btn">Cập nhật</span>
					</button>
					<button type="button" class="bm-btn btn-cancel">Hủy</button>
				</p>
                <input type="hidden" name="action" value="editjs">
                <input type="hidden" name="colspan" value="7">                                
                <input type="hidden" name="submitted" value="1">
			</div>
		</div>
	</td>
</tr>
