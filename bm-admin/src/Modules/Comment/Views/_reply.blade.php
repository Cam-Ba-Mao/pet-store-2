<tr id="replyrow" class="inline-edit-row" style="">
    <td colspan="5" class="colspanchange">
        <style>
            #replyrow td {
                padding: 0;
                border: 1px solid var(--ws-color-border);
            }
            #replyrow .comment-reply {
                gap: 5px;
                padding: 10px;
                display: grid;
                background: #fafafa !important;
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
            @media screen and (max-width: 767px)
            {
                #replyrow td {
                    padding: 0;
                    border: 0;
                }
            }
        </style>
        <script>
            var action = "{{ admin_url('comment', 'action', ['do' => 'replyto', 'id' => $comment->id]) }}";
            var replyrow = document.getElementById("replyrow");

            // Nút Hủy
            replyrow.querySelector(".btn-cancel").addEventListener("click", function () {
                replyrow.style.transition = "opacity 0.2s";
                replyrow.style.opacity = "0";
                setTimeout(function () {
                    replyrow.remove();
                }, 200);
            });

            // Nút Gửi
            replyrow.querySelector(".bm-btn-submit").addEventListener("click", function () {
                var data = new FormData();
                data.append("_token", "{{ csrf_token() }}");
                data.append("submitted", 1);
                data.append("replycontent", editor_replycontent.getData());

                fetch(action, {
                    method: "POST",
                    body: data,
                    headers: {
                        "X-Requested-With": "XMLHttpRequest",
                    },
                })
                .then(response => response.json())
                .then(response => {
                    if (response.notice && !response.html) {
                        var commentReply = replyrow.querySelector(".comment-reply");
                        commentReply.insertAdjacentHTML("beforeend", response.notice);
                        var noticeError = commentReply.querySelector(".notice-error");
                        if (noticeError) {
                            noticeError.style.margin = "10px 0 5px";
                        }
                    } else {
                        // Thêm phần tử HTML trả về phía sau replyrow
                        replyrow.insertAdjacentHTML("afterend", response.html);

                        replyrow.style.transition = "opacity 0.2s";
                        replyrow.style.opacity = "0";
                        setTimeout(function () {
                            replyrow.remove();
                            var newRow = document.getElementById("row_" + response.comment_id);
                            if (newRow) {
                                newRow.style.display = "none";
                                newRow.style.transition = "opacity 0.2s";
                                newRow.style.opacity = "0";
                                newRow.style.display = "";
                                setTimeout(() => {
                                    newRow.style.opacity = "1";
                                }, 10);
                            }
                        }, 200);

                        if (typeof response.htmlid !== "undefined") {
                            var targetRow = document.getElementById("row_" + response.id);
                            if (targetRow) {
                                targetRow.outerHTML = response.htmlid;
                                targetRow.removeAttribute("style");
                            }
                        }
                    }
                })
                .catch(error => console.error("Fetch error:", error));
            });
        </script>

        <div class="comment-reply">
            <span id="replyhead" class="replyhead">Trả lời phản hồi</span>
            <div id="replycontainer">
                <script src="{{ bm_admin_directory_uri('html/dist/editors/ckeditor/ckeditor.js') }}" language="javascript"></script>
                <textarea name="replycontent" cols="40" rows="10" id="editor-replycontent" class="bm-form-control"></textarea>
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
            <div id="replysubmit" class="submit">
                <p class="reply-submit-buttons">
                    <button type="button" class="bm-btn-submit">
                        <span id="replybtn">{{ $comment->status == 'pending' ? 'Duyệt và Trả lời' : 'Trả lời' }}</span>
                    </button>
                    <button type="button" class="btn-cancel bm-btn">Hủy</button>
                </p>
            </div>
        </div>
    </td>
</tr>