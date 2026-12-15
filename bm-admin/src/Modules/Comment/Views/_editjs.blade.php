<tr id="replyrow" class="inline-edit-row" style="">
    <td colspan="5" class="colspanchange">
        <style>
            #replyrow {
                transform: translateY(-1px);
            }
            #replyrow td {
                padding: 0;
                border: 1px solid var(--ws-color-border);
            }
            #replyrow .comment-reply {
                gap: 5px;
                padding: 10px;
                display: grid;
                transform: translateY(-1px);
                background: #fafafa !important;
                border-top: 1px solid var(--ws-color-border);
            }
            #replyrow .comment-reply .replyhead {
                font-weight: 500;
            }
            .reply-submit-buttons {
                gap: 10px;
                display: flex;
                margin: 5px 0 0;
                align-items: center;
            }
            .comments-view-item-link {
                display: block;
                margin-top: 2px;
                font-size: 12px;
            }
            .comment-count-moderated {
                min-width: 20px;
                min-height: 20px;
                padding: 2px 5px;
                background: #d63638;
                border: 2px solid #fff;
                font-weight: 400;
                font-size: 10px;
                display: inline-grid;
                align-items: center;
                margin-top: -10px;
                position: relative;
                margin-left: -3px;
            }
            .comment-count-moderated:focus {
                outline: 1px solid transparent;
                box-shadow: 0 0 0 1px #4f94d4, 0 0 2px 1px rgb(79 148 212 / 80%);
            }
            .edithead {
                gap: 10px;
                display: flex;
                margin-top: 5px;
                min-height: 30px;
                align-items: center;
            }
            .edithead .inside {
                gap: 5px;
                display: flex;
                align-items: center;
            }
            .edithead .inside label {
                margin: 0;
                font-weight: 400;
                white-space: nowrap;
            }
            @media screen and (max-width: 767px)
            {
                .edithead {
                    display: grid;
                }
                .edithead .inside {
                    display: grid;
                }
                #replyrow td {
                    padding: 0;
                    border: 0;
                }
            }
        </style>
        <script>
            const editjsURL = "{{ admin_url('comment', 'action', ['do' => 'editjs', 'id' => $comment->id]) }}";
            const replyrow = document.getElementById("replyrow");

            // Hàm fadeOut mô phỏng jQuery
            function fadeOut(element, duration = 200, callback) {
                element.style.transition = `opacity ${duration}ms`;
                element.style.opacity = "1";
                requestAnimationFrame(() => {
                    element.style.opacity = "0";
                    setTimeout(() => {
                        if (typeof callback === "function") callback.call(element);
                    }, duration);
                });
            }

            // Nút Hủy
            const btnCancel = replyrow.querySelector(".btn-cancel");
            if (btnCancel) {
                btnCancel.addEventListener("click", function (e) {
                    e.preventDefault();
                    console.log("object");
                    fadeOut(replyrow, 200, function () {
                        this.remove();
                    });
                });
            }

            // Nút Gửi / Cập nhật phản hồi
            const btnSubmit = replyrow.querySelector(".bm-btn-submit");
            if (btnSubmit) {
                btnSubmit.addEventListener("click", function () {
                    const form = this.closest("tr");
                    const data = new FormData();
                    data.append("_token", "{{ csrf_token() }}");
                    data.append("submitted", 1);
                    data.append("name", form.querySelector('[name="newcomment_name"]').value);
                    data.append("phone", form.querySelector('[name="newcomment_phone"]').value);
                    data.append("email", form.querySelector('[name="newcomment_email"]').value);
                    data.append("mark", form.querySelector('[name="newcomment_mark"]').value);
                    data.append("replycontent", editor_replycontent.getData());

                    fetch(editjsURL, {
                        method: "POST",
                        body: data,
                        headers: {
                            "X-Requested-With": "XMLHttpRequest"
                        }
                    })
                    .then(response => response.json())
                    .then(response => {
                        const oldRow = document.getElementById("row_" + response.id);
                        if (oldRow) oldRow.remove();

                        replyrow.insertAdjacentHTML("afterend", response.html);

                        fadeOut(replyrow, 200, function () {
                            this.remove();
                            const newRow = document.getElementById("row_" + response.id);
                            if (newRow) {
                                newRow.style.opacity = "0";
                                newRow.style.transition = "opacity 0.2s";
                                newRow.style.display = "";
                                requestAnimationFrame(() => {
                                    newRow.style.opacity = "1";
                                });
                            }
                        });
                    })
                    .catch(error => console.error("Fetch error:", error));
                });
            }

            // Gọi dropdown
            const markSelect = document.getElementById("newcomment_mark");
            if (markSelect && typeof ws !== "undefined" && typeof ws.dropdown === "function") {
                ws.dropdown(markSelect);
            }
        </script>

        <div class="comment-reply">
            <span id="replyhead" class="replyhead">Sửa phản hồi</span>
            <div id="replycontainer">
                <script src="{{ bm_admin_directory_uri('html/dist/editors/ckeditor/ckeditor.js') }}" language="javascript"></script>
                <textarea name="replycontent" cols="40" rows="10" id="editor-replycontent" class="form-control" style="visibility: hidden; display: none;">{{ $comment->content }}</textarea>
                <script>
                    var editor_replycontent = CKEDITOR.replace('editor-replycontent', {
                    	toolbar: 'Normal',
                    	height: '150',
                    	versionCheck: false,
                    	allowedContent: true,
                    	autoParagraph : false,
                    	language : 'vi',
                    	toolbarGroups: [{
                    		name: 'paragraph',
                    		groups: [
                    			'basicstyles',
                    			'list',
                    			'align',
                    			'links',
                    			'colors',
                    		]
                    	}],
                    	removeButtons: 'Save,NewPage,Preview,Print,Cut,Copy,Find,Replace,SelectAll,Scayt,Form,Checkbox,Radio,TextField,Textarea,Select,Button,ImageButton,HiddenField,Outdent,Indent,BidiLtr,BidiRtl,Language,Flash,Smiley,SpecialChar,About,Subscript,Superscript,HorizontalRule,PageBreak,Strike,RemoveFormat,Anchor,Paste,PasteFromWord,CreateDiv,ShowBlocks,Youtube,NumberedList'
                    });
                    CKEDITOR.on('dialogDefinition', function(ev){
                    	var dialogName = ev.data.name;
                    	var dialogDefinition = ev.data.definition;
                    	if(['link', 'image2'].includes(dialogName)) {
                    		dialogDefinition.removeContents('upload');
                    		dialogDefinition.removeContents('Upload');
                    	}
                    });
                </script>			
            </div>
            <div id="edithead-wrap">
                <div class="edithead">
                    <div class="inside">
                        <label for="author-name">Tên</label>						
                        <input type="text" name="newcomment_name" value="{{ $comment->author }}" id="author-name" class="bm-form-control" size="30">
                    </div>
                    <div class="inside">
                        <label for="author-email">Email</label>						
                        <input type="email" name="newcomment_email" value="{{ $comment->author_email }}" id="author-email" class="bm-form-control" size="30">
                    </div>
                    <div class="inside">
                        <label for="author-phone">Điện thoại</label>						
                        <input type="text" name="newcomment_phone" value="{{ $comment->author_phone }}" id="author-phone" class="bm-form-control" size="30">
                    </div>
                    <div class="inside">
                        <label for="newcomment_mark">Điểm sao</label>						
                        <select name="newcomment_mark" id="newcomment_mark" class="bm-form-control">
                            <option value="1" @selected($comment->hvote == 1)>1 sao</option>
                            <option value="2" @selected($comment->hvote == 2)>2 sao</option>
                            <option value="3" @selected($comment->hvote == 3)>3 sao</option>
                            <option value="4" @selected($comment->hvote == 4)>4 sao</option>
                            <option value="5" @selected($comment->hvote == 5)>5 sao</option>
                        </select>
                    </div>
                </div>
            </div>
            <div id="replysubmit" class="submit">
                <p class="reply-submit-buttons">
                    <button type="button" class="bm-btn-submit">
                        <span id="replybtn">Cập nhật phản hồi</span>
                    </button>
                    <button type="button" class="btn-cancel bm-btn">Hủy</button>
                </p>
            </div>
        </div>
    </td>
</tr>