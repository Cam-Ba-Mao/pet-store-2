function SortableMetaboxes() {
    const script = document.createElement('script');
    script.src = 'https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js';
    script.onload = () => {
        const el = document.getElementById('sortable-metaboxes');
        if (el) {
            Sortable.create(el, {
                animation: 150,
                handle: '.move-row',
                direction: 'vertical',
            });
        }
    };
    document.head.appendChild(script);
}

var BMFIELDS = {
    findSelector: function(el, selector) {
        el = el.parentNode;
        while (el && el !== document) {
            if (el.matches(selector)) return el;
            el = el.parentElement;
        }
        return null;
    },
    replaceIndex: function(name, level, index) {
        const regex = new RegExp(`((?:\\[[^\\]]+]){${level}})\\[\\d+]`);
        return name.replace(regex, `$1[${index}]`);
    },
    repeater: {
        dropdown: function(sel){
            var width = sel.offsetWidth;
            width = (width > 85) ? 'auto' : 'auto';
        
            if(sel.length < 10) {
                $(sel).select2({
                    width: width,
                    dropdownAutoWidth: true,
                    minimumResultsForSearch: Infinity,
                });
                // console.log(width);
            }
            else {
                
                $(sel).select2({
                    width: width,
                    dropdownAutoWidth: true,
                });
            }
        },
        doAdd: function(button) {
            const repeater = button.closest('.bm-field-repeater'),
                items = repeater.querySelector('.bm-field-repeater__items'),
                fields = repeater.querySelectorAll('.bm-field-repeater-item'),
                fieldFirst = items.querySelector('.bm-field-repeater-item');

            if (fieldFirst.classList.contains('hide')) {
                fieldFirst.classList.remove('hide');
                return;
            }

            const fieldClone = fieldFirst.cloneNode(true);

            fieldClone.querySelectorAll('select, input, textarea, .bm-upload-button__picture, [type=button]').forEach(el => {
                const tagName = el.tagName.toLowerCase();

                if (['input', 'textarea'].includes(tagName)) {
                    el.value = '';
                    el.setAttribute('value', '');
                    el.style.height = 'auto'; // reset height for textarea
                }

                if (el.classList.contains('bm-upload-button__picture')) {
                    el.remove();
                }

                if (el.classList.contains('bm-btn')) {
                    el.classList.add('hide');
                    if (el.classList.contains('set-thumbnail')) {
                        el.classList.remove('hide');
                    }
                    if (el.parentNode.classList.contains('bm-field-repeater-actions')) {
                        el.classList.remove('hide');
                    }
                }

                if (el.classList.contains('select2-hidden-accessible')) {
                    $(el).select2('destroy');
                    el.classList.remove('select2-hidden-accessible');
                    el.parentNode.querySelector('.select2').remove();
                }
            });

            fieldClone.querySelectorAll('.bm-field-repeater').forEach(subRepeater => {
                const subItems = subRepeater.querySelector('.bm-field-repeater__items'),
                    subFields = subItems.querySelectorAll('.bm-field-repeater-item');

                subFields.forEach((subField, index) => {
                    if (index === 0) {
                        subField.classList.add('hide');
                    } else {
                        subField.remove();
                    }
                });

                const addBtn = subRepeater.querySelector('.add-item');
                if (addBtn) addBtn.classList.remove('hide');
            });

            items.appendChild(fieldClone);

            BMFIELDS.repeater.doRename(repeater);
        },
        doCopy: function(button) {
            let fieldClone,
            repeater = button.closest('.bm-field-repeater'),
            field = button.closest('.bm-field-repeater-item');
            fieldClone = field.cloneNode(true);
            field.parentNode.insertBefore(fieldClone, field.nextSibling);
            BMFIELDS.repeater.doRename(repeater);
        },
        doSort: function(repeater) {
            const script = document.createElement('script');
            script.src = 'https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js';
            script.onload = () => {
                repeater.querySelectorAll('.bm-field-repeater__items').forEach(items => {
                    Sortable.create(items, {
                        animation: 150,
                        handle: '.move-row',
                        direction: 'vertical',
                        onEnd: (ui) => {
                            BMFIELDS.repeater.doRename(repeater);
                        }
                    });
                });
            };
            document.head.appendChild(script);
        },
        doInsert: function(button) {
            let repeater = button.closest('.bm-field-repeater'),
            field = button.closest('.bm-field-repeater-item'),
            items = repeater.querySelector('.bm-field-repeater__items'),
            fields = repeater.querySelectorAll('.bm-field-repeater-item'),
            fieldFirst = items.querySelector('.bm-field-repeater-item');
            if (fieldFirst.classList.contains('hide')) {
                return fieldFirst.classList.remove('hide');
            }
            const fieldClone = fieldFirst.cloneNode(true);
            fieldClone.querySelectorAll('select, input, textarea, .bm-upload-button__picture, [type=button]').forEach(el => {
                let tagName = el.tagName.toLowerCase();
                if (['input', 'textarea'].includes(tagName)) {
                    el.value = '';
                    el.setAttribute('value', '');
                }
                if (el.classList.contains('bm-upload-button__picture')) {
                    el.remove();
                }
                if (el.classList.contains('bm-btn')) {
                    el.classList.add('hide');
                    if (el.classList.contains('set-thumbnail')) {
                        el.classList.remove('hide');
                    }
                }
                if (el.classList.contains('select2-hidden-accessible')) {
                    $(el).select2('destroy');
                    el.classList.remove('select2-hidden-accessible');
                    el.parentNode.querySelector('.select2').remove();
                }
            });
            fieldClone.querySelectorAll('.bm-field-repeater-item').forEach((field, index) => {
                field.classList.add('hide');
                field.parentNode.parentNode.querySelector('.add-item').classList.remove('hide');
                if (index) {
                    field.remove();
                }
            });
            field.parentNode.insertBefore(fieldClone, field.nextSibling);
            BMFIELDS.repeater.doRename(repeater);
        },
        doRemove: function(button) {
            let isEmpty = true,
            repeater = button.closest('.bm-field-repeater'),
            field = button.closest('.bm-field-repeater-item'),
            fieldName = field.getAttribute('data-field-name'),
            fields = repeater.querySelectorAll('.bm-field-repeater-item');
            field.querySelectorAll('input').forEach(input => {
                if (isEmpty && input.value) {
                    isEmpty = false;
                }
            });
            if (isEmpty) {
                if(1 === repeater.querySelectorAll('.bm-field-repeater-item').length) {
                    field.classList.add('hide');
                    field.querySelectorAll('select, input, textarea, .bm-upload-button__picture, [type=button]').forEach(el => {
                        let tagName = el.tagName.toLowerCase();
                        if (['input', 'textarea'].includes(tagName)) {
                            el.value = '';
                        }
                        if (el.classList.contains('bm-upload-button__picture')) {
                            el.remove();
                        }
                        if (el.classList.contains('bm-btn')) {
                            el.classList.add('hide');
                            if (el.classList.contains('set-thumbnail')) {
                                el.classList.remove('hide');
                            }
                        }
                    });
                    field.querySelectorAll('.bm-field-repeater-item').forEach((item, index) => {
                        item.classList.add('hide');
                        item.parentNode.parentNode.querySelector('.add-item').classList.remove('hide');
                        if (index) {
                            item.remove();
                        }
                    });
                }
                else {
                    field.remove();
                }
                return BMFIELDS.repeater.doRename(repeater);
            }
            if (confirm(`Xóa ${fieldName}`)) {
                if(1 === fields.length) {
                    field.classList.add('hide');
                    field.querySelectorAll('select, input, textarea, .bm-upload-button__picture, [type=button]').forEach(el => {
                        let tagName = el.tagName.toLowerCase();
                        if (['input', 'textarea'].includes(tagName)) {
                            el.value = '';                  // reset value hiện tại
                            el.setAttribute('value', '');   // reset luôn attribute value
                            el.disabled = true;             // chặn submit (đặc biệt cho row template hide)
                        }
                        if (el.classList.contains('bm-upload-button__picture')) {
                            el.remove();
                        }
                        if (el.classList.contains('bm-btn')) {
                            el.classList.add('hide');
                            if (el.classList.contains('set-thumbnail')) {
                                el.classList.remove('hide');
                            }
                        }
                    });
                    field.querySelectorAll('.bm-field-repeater-item').forEach((item, index) => {
                        item.classList.add('hide');
                        item.parentNode.parentNode.querySelector('.add-item').classList.remove('hide');
                        if (index) {
                            item.remove();
                        }
                    });
                } else {
                    field.remove();
                }
                return BMFIELDS.repeater.doRename(repeater);
            }
        },
        doRename: function(repeater, level = 1) {
            if (BMFIELDS.findSelector(repeater, '.bm-field-repeater')) {
                level++;
            }
            document.querySelectorAll('.tooltip').forEach(tooltip => tooltip.remove());
            repeater.querySelectorAll(':scope > div > .bm-field-repeater-item').forEach((field, index) => {
                field.querySelectorAll('select, input, textarea, label, button').forEach(el => {
                    if (el.name) {
                        el.name = BMFIELDS.replaceIndex(el.name, level, index);
                    }
                    if (el.id) {
                        el.id = el.id.replace(/(\D+)(\d+)(\D*)$/, (match, p1, p2, p3) => {
                            return p1 + index + p3;
                        });
                        if (el.hasAttribute('onchange')) {
                            const oldOnchange = el.getAttribute('onchange');
                            const updatedOnchange = oldOnchange.replace(/#\w+\d+\w+/g, `#${el.id}`);
                            el.setAttribute('onchange', updatedOnchange);
                        }
                    }
                    if (el.htmlFor) {
                        el.htmlFor = el.htmlFor.replace(/([a-z]+)(\d+)([a-z]*)/i, (match, p1, p2, p3) => {
                            return p1 + index + p3;
                        });
                    }
                    if (el.classList.contains('btn-upload') && el.hasAttribute('href')) {
                        let oldId = field.querySelector('[type=hidden]').id,
                        newId = oldId.replace(/(\D+)(\d+)(\D*)$/, (match, p1, p2, p3) => {
                            return p1 + index + p3;
                        });
                        el.setAttribute(
                            'href',
                            el.getAttribute('href').replace(/field_id=([^&]+)/, `field_id=${newId}`)
                        );
                    }
                    const tagName = el.tagName.toLowerCase();
                    if ('select' === tagName) {
                        if (el.classList.contains('select2-hidden-accessible')) {
                            $(el).select2('destroy');
                        }
                        repeater.dropdown(el);
                    }
                });
                field.querySelectorAll('.bm-field-repeater').forEach(subRepeater => {
                    BMFIELDS.repeater.doRename(subRepeater, level + 1);
                });
            });
            return false;
        },
        init: function() {
            document.addEventListener('click', (e) => {
                if (e.target.closest('.add-item')) {
                    BMFIELDS.repeater.doAdd(e.target);
                }
                if (e.target.closest('.add-row')) {
                    BMFIELDS.repeater.doInsert(e.target);
                }
                if (e.target.closest('.remove-row')) {
                    BMFIELDS.repeater.doRemove(e.target);
                }
                if (e.target.closest('.copy-row')) {
                    BMFIELDS.repeater.doCopy(e.target);
                }
            });
            document.querySelectorAll('.bm-field-repeater').forEach(repeater => {
                BMFIELDS.repeater.doSort(repeater);
            });
        }
    }
};

document.addEventListener('DOMContentLoaded', (event) => {
    BMFIELDS.repeater.init();
    SortableMetaboxes();
});