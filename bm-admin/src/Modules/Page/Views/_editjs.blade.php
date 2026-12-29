<tr id="editjs" class="inline-edit-row">
	<td colspan="8">
		<div class="editjs-inner">
			<div id="editjs-container" class="colspanchange">
				<div class="inline-edit-col-left">
					<span id="editjs-head" class="editjs-head">Sửa nhanh</span>
					<div class="edithead">
						<div class="inside inline-edit-title">
							<label for="new_title">Tiêu đề</label>
                            <input type="text" name="new_title" value="{{ $page->title ?? "" }}" required="1" id="new_title" class="bm-form-control">
						</div>
						<div class="inside inline-edit-slug">
							<label for="new_slug">Đường dẫn</label>							
                            <input type="text" name="new_slug" value="{{ $page->slug ?? '' }}" id="new_slug" class="bm-form-control">
						</div>
						<div class="inside inline-edit-author">
							<label for="new_author">Tác giả</label>							
                            <select name="new_author" id="new_author" class="bm-form-control">
								@foreach($users as $user)
									<option value="{{ $user->id }}"
										{{ (isset($page) && $page->user_id == $user->id) ? 'selected' : '' }}>
										{{ $user->display_name }} ({{ $user->user_login }})
									</option>
								@endforeach
                            </select>
						</div>
					</div>
				</div>
				<div class="inline-edit-col-right">
                    <div class="edithead">
						<div class="inside inside-group">
							<div class="inside inside-status">
								<label for="new_post_status">Trạng thái</label>								
                                <select name="new_post_status" id="new_post_status" class="bm-form-control">
									@foreach(\BmAdmin\Core\Services\PostPolicy::statuses(TAXONOMY) as $value => $label)
                                    @continue($value === 'future' && $page->status !== 'future') {{-- Sửa nhanh không có ô ngày để hẹn giờ --}}
                                    <option value="{{ $value }}" {{ $page->status === $value ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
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
