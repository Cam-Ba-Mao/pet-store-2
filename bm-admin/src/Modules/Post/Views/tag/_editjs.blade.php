<tr id="editjs" class="inline-edit-row">
	<td colspan="{{ $colspan }}">
		<div class="editjs-inner">
			<div id="editjs-container" class="colspanchange">
				<div class="inline-edit-col-left">
					<span id="editjs-head" class="editjs-head">Sửa nhanh</span>
					<div class="edithead">
						<div class="inside inline-edit-title">
							<label for="new_title">Tiêu đề</label>
                            <input type="text" name="new_title" value="{{ $tag->title ?? '' }}" required="1" id="new_title" class="bm-form-control">
						</div>
						<div class="inside inline-edit-slug">
							<label for="new_slug">Đường dẫn</label>							
                            <input type="text" name="new_slug" value="{{ $tag->slug ?? '' }}" id="new_slug" class="bm-form-control">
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
                {{-- <input type="hidden" name="colspan" value="5">                                 --}}
                <input type="hidden" name="submitted" value="1">
			</div>
		</div>
	</td>
</tr>
