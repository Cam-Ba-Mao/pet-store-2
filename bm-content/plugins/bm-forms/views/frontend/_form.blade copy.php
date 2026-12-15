<?php

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}
    $lang = frontend_locale();
    $invalidMessage = $lang == 'vi' ? 'Trường này là bắt buộc' : 'This field is required';
    $submitText = $lang == 'vi' ? 'Gửi' : 'Submit';
?>
<script>
    var invalidMessage = '<?php echo $invalidMessage; ?>';
</script>
<?php if (session('success')): ?>
    <div class="bm-admin-notice notice-success">
        <div class="bm-admin-notice__content">{{ session('success') }}</div>
        <button class="notice-dismiss" type="button"></button>
    </div>
<?php else: ?>
    <?php if (session('error')): ?>
        <div class="bm-admin-notice notice-error">
            <div class="bm-admin-notice__content">{{ session('error') }}</div>
            <button class="notice-dismiss" type="button"></button>
        </div>
    <?php endif; ?>
    <?php if (!empty($form->fields) && is_array($form->fields)): ?>
        <form action="<?php echo route('bmform.submit', ['id' => $form->id]); ?>" method="POST" class="bm-frontend-form" id="bmform-<?php echo $form->id; ?>" novalidate>
            <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">
            <?php if (!isset($showTitle) || $showTitle): ?>
                <h3><?= htmlspecialchars($form->title); ?></h3>
            <?php endif; ?>
            <div class="bm-field-container">
                <?php foreach ($form->fields as $index => $field): ?>
                    <?php
                        $name = $field['name'] ?? '';
                        $label = $field['label'] ?? ucfirst($name);
                        $type = $field['type'] ?? 'text';
                        $required = !empty($field['required']) ? 'required' : '';
                        $placeholder = $field['placeholder'] ?? '';
                        $field_id = 'field_' . $form->id . '_' . $index;
                        $maxlength = isset($field['maxlength']) ? 'maxlength="' . (int)$field['maxlength'] . '"' : '';
                    ?>
                    <div class="bm-field">
                        <label for="<?php echo $field_id; ?>" class="bm-field-label">
                            <?php echo htmlspecialchars($label); ?>
                            <?php if ($required): ?><span class="bm-required-label">*</span><?php endif; ?>
                        </label>

                        <?php if ($type === 'textarea'): ?>
                            <textarea name="<?php echo htmlspecialchars($name); ?>"
                                id="<?php echo $field_id; ?>"
                                class="bm-form-control"
                                placeholder="<?php echo htmlspecialchars($placeholder); ?>"
                                <?php echo $required; ?>
                                <?php echo $maxlength; ?>></textarea>
                        <?php else: ?>
                            <input type="<?php echo htmlspecialchars($type); ?>"
                                name="<?php echo htmlspecialchars($name); ?>"
                                id="<?php echo $field_id; ?>"
                                class="bm-form-control"
                                placeholder="<?php echo htmlspecialchars($placeholder); ?>"
                                <?php echo $required; ?>
                                <?php echo $maxlength; ?>>
                        <?php endif; ?>
                        <span class="invalid-message" style="display: none;"><?= $invalidMessage ?></span>
                    </div>
                <?php endforeach; ?>
                <?php if (!empty($form->recaptcha) && $form->recaptcha == '1'): ?>
                    <div class="bm-field bm-captcha">
                        <?php google_recaptcha_verify_form(); ?>
                    </div>
                <?php endif; ?>
            </div>
            <input type="hidden" name="bm_start" value="<?php echo time(); ?>">
            <div style="display:none">
                <label for="bm_hp">Leave this field empty</label>
                <input type="text" name="bm_hp" id="bm_hp" autocomplete="off">
            </div>
            <div class="bm-submit-container">
                <button type="submit" class="bm-submit"><?= $submitText; ?></button>
            </div>
        </form>
    <?php else: ?>
        <p>Form này chưa có trường nào được định nghĩa.</p>
    <?php endif; ?>
<?php endif; ?>
<script>
    (function () {
    function handleSubmitForm() {
        document.addEventListener("click", function(e) {
            const btn = e.target.closest(".bm-submit");
            if (!btn) return;

            e.preventDefault();
            const form = btn.closest(".bm-frontend-form");

            if (validateForm(form)) {
                console.log("Form hợp lệ, tiến hành submit...");
                form.submit(); // hoặc AJAX
            } else {
                // Lấy tất cả group lỗi
                const errorGroups = form.querySelectorAll(".bm-has-error");

                errorGroups.forEach(group => {
                    const inputs = group.querySelectorAll(".bm-form-control, input[type='radio'], input[type='checkbox']");

                    inputs.forEach(input => {
                        if (input.type === "radio" || input.type === "checkbox") {
                            if (!input.dataset.changeBound) {
                                input.addEventListener("change", function () {
                                    const group = input.closest('.bm-field');
                                    if (group) {
                                        // lấy 1 input required trong group làm đại diện
                                        const representative = group.querySelector("input[required]") || group.querySelector("input");
                                        if (representative) {
                                            validateInput(representative);
                                        }
                                    }
                                });
                                input.dataset.changeBound = "1";
                            }
                        }
                        else {
                            if (!input.dataset.blurBound) {
                                input.addEventListener("blur", function () {
                                    validateInput(input);
                                });
                                input.dataset.blurBound = "1";
                            }
                        }
                    });
                });
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        handleSubmitForm();
    });
})();
</script>