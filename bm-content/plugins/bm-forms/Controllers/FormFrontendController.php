<?php
namespace BmContent\Plugins\BMForms\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use BmContent\Plugins\BMForms\Models\FormModel;
use BmContent\Plugins\BMForms\Models\FormEntryModel;
use BmContent\Plugins\BMForms\Services\GoogleSheetService;

class FormFrontendController extends Controller
{
    public function submit(Request $request, $id)
    {
        if ($request->filled('bm_hp')) {
            // Honeypot bị điền => bot
            return response('Spam detected.', 400);
        }

        // $start = intval($request->input('bm_start'));
        // if (time() - $start < 2) {
        //     return response('Gửi quá nhanh, nghi ngờ bot.', 400);
        // }

        $form = FormModel::findOrFail($id);

        $ip = request()->ip();
        $key = 'bmform_' . $form->id . '_ip_' . $ip;

        // if (cache()->has($key)) {
        //     return response('Bạn gửi quá nhiều. Vui lòng thử lại sau.', 429);
        // }

        // cache()->put($key, true, 2); // Giới hạn 1 lần gửi mỗi 2s

        // ✅ Kiểm tra captcha
        if (!empty($form->recaptcha) && $form->recaptcha == 1) {
            if (!google_recaptcha_verify()) {
                // return redirect()->back()->with('error', 'Vui lòng xác minh bạn không phải là robot!');
                return response()->json([
                    'status' => 'error',
                    'message' => 'Vui lòng xác minh bạn không phải là robot!'
                ], 422);
            }
        }

        // Tạo rules từ field cấu hình
        $rules = [];

        foreach ($form->fields as $field) {
            $name = $field['name'] ?? null;

            if (!$name) continue;

            $fieldRules = [];

            if (!empty($field['required'])) {
                $fieldRules[] = 'required';
            } else {
                $fieldRules[] = 'nullable';
            }

            // Gợi ý thêm theo type
            switch ($field['type']) {
                case 'email':
                    $fieldRules[] = 'email';
                    break;
                case 'number':
                    $fieldRules[] = 'numeric';
                    break;
                // ... thêm nếu cần
            }

            $rules[$name] = implode('|', $fieldRules);
        }

        // Validate theo rules tự động sinh
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'validation_error',
                'errors' => $validator->errors()
            ], 422);
        }

        $validated = $validator->validated();
        
        // Validate theo rules tự động sinh
        // $validated = $request->validate($rules);

        // =====================================================
        //     TẠO ENTRY TRƯỚC — GIỐNG WPForms
        // =====================================================
        $entry = FormEntryModel::create([
            'form_id'     => $form->id,
            'data'        => [],    // sẽ update lại sau
            'ip_address'  => $request->ip(),
            'user_agent'  => $request->header('User-Agent'),
        ]);

        if (empty($form->upload_hash)) {
            // Tự tạo hash bằng PHP (tạo 32 ký tự hex)
            $form->upload_hash = bin2hex(random_bytes(16));
            $form->save();
        }

        // Thư mục giống WPForms: uploads/bmforms/{formID}-{hash}
        $folder = $form->id . '-' . $form->upload_hash;

        $rootPath = base_path();

        $uploadDir = "uploads/bmforms/$folder";
        $targetPath = $rootPath . '/' . $uploadDir;

        if (!is_dir($targetPath)) {
            mkdir($targetPath, 0777, true);
        }

        $uploadToken = $request->input('bm_upload_token');
        $tmpRoot = base_path();
            
        foreach ($form->fields as $field) {
            if ($field['type'] !== 'file-upload') continue;

            $name = $field['name'];

            if (empty($validated[$name]) || !is_array($validated[$name])) continue;

            $finalUrls = [];

            foreach ($validated[$name] as $tmpRelativePath) {

                $tmpFullPath = $tmpRoot . '/' . $tmpRelativePath;

                if (!file_exists($tmpFullPath)) continue;

                $ext = pathinfo($tmpFullPath, PATHINFO_EXTENSION);

                $newFilename = sprintf(
                    '%s-%d-%d-%s.%s',
                    $name,
                    $form->id,
                    $entry->id,
                    uniqid(),
                    $ext
                );

                $finalPath = $targetPath . '/' . $newFilename;

                rename($tmpFullPath, $finalPath);

                $finalUrls[] = url("$uploadDir/$newFilename");
            }

            // LƯU LẠI ARRAY URL CUỐI
            $validated[$name] = $finalUrls;
        }

        $tmpDir = $tmpRoot . "/uploads/bmforms/tmp/$uploadToken";

        if (is_dir($tmpDir)) {
            foreach (glob("$tmpDir/*") as $file) {
                @unlink($file);
            }
            @rmdir($tmpDir);
        }

        // =====================================================
        //     LƯU CHỮ KÝ base64 (DYNAMIC FIELD NAME)
        // =====================================================
        foreach ($form->fields as $field) {

            if ($field['type'] !== 'signature') continue;

            $name = $field['name'];

            if (empty($validated[$name])) continue;

            $base64 = $validated[$name];

            if (preg_match('/^data:image\/png;base64,/', $base64)) {

                $base64 = str_replace('data:image/png;base64,', '', $base64);
                $base64 = str_replace(' ', '+', $base64);
                $imageData = base64_decode($base64);

                // Tên file giống WPForms
                $filename = 'signature-' . $entry->id . '-' . uniqid() . '.png';

                // Absolute path
                $fullPath = $targetPath . '/' . $filename;

                file_put_contents($fullPath, $imageData);

                // Public URL
                $validated[$name] = url($uploadDir . '/' . $filename);
            }
        }

        // =====================================================
        //     UPDATE LẠI ENTRY SAU KHI LƯU SIGNATURE
        // =====================================================
        $entryData = [];

        foreach ($form->fields as $field) {

            $name = $field['name'];
            $type = $field['type'];
            $label = $field['label'] ?? ucfirst($name);

            $entryData[$name] = [
                'label' => $label,
                'type'  => $type,
                'value' => $validated[$name] ?? null
            ];
        }

        $entry->data = $entryData;
        $entry->save();

        $this->sendGoogleSheet($form, $validated);

        /**
         * ===== GỬI EMAIL =====
         */
        $this->sendEmail($form, $validated);

        // Tuỳ bạn redirect hoặc trả HTML
        // return redirect()->back()->with('success', 'Cảm ơn bạn đã gửi thông tin.');
        return response()->json([
            'status'  => 'success',
            'message' => 'Cảm ơn bạn đã gửi thông tin.'
        ]);
    }

    public function upload(Request $request, $form_id)
    {
        $form = FormModel::findOrFail($form_id);

        if (!$request->hasFile('file')) {
            return response()->json(['status' => 'error', 'message' => 'Không có file.']);
        }

        $token = $request->input('bm_upload_token') ?? session()->getId();
        $file  = $request->file('file');

        // Root path
        $rootPath = base_path();

        $tmpDir = "uploads/bmforms/tmp/$token";
        $targetPath = $rootPath . '/' . $tmpDir;

        if (!is_dir($targetPath)) {
            mkdir($targetPath, 0777, true);
        }

        $filename = uniqid("tmp_") . '.' . $file->getClientOriginalExtension();
        $file->move($targetPath, $filename);

        return response()->json([
            'status'   => 'success',
            'tmp'      => "$tmpDir/$filename", // 👉 path tạm
            'filename' => $filename,
        ]);
    }

    public function sendGoogleSheet($form, $validated)
    {
        // =====================
        //  ĐẨY DỮ LIỆU LÊN GOOGLE SHEET
        // =====================
        try {
            // Chỉ push nếu bật
            if (!empty($form->google_sheet_enable) &&
                !empty($form->google_sheet_id) &&
                !empty($form->google_sheet_tab_name)) {

                $sheet = new GoogleSheetService();

                // Merge header và lấy header hiện tại
                $mergedHeader = $this->ensureGoogleSheetHeader($form, $sheet);

                // Build row theo header
                $row = $this->buildGoogleSheetRowWithMergedHeader($mergedHeader, $form, $validated);

                // Append dữ liệu
                $sheet->append(
                    $form->google_sheet_id,
                    $form->google_sheet_tab_name,
                    $row
                );
            }

        } catch (\Exception $e) {
            \Log::error("GOOGLE SHEET ERROR: " . $e->getMessage());
        }
    }

    public function sendEmail($form, $validated) {
        $formDataHtml = '';
        foreach ($form->fields as $field) {
            $name  = $field['name'] ?? null;
            $label = $field['label'] ?? ucfirst($name);

            if (!$name || !isset($validated[$name])) continue;

            $value = $validated[$name];

            // ============================
            // XỬ LÝ THEO KIỂU DỮ LIỆU
            // ============================
            if (is_array($value)) {

                // File upload → mảng URL
                if ($field['type'] === 'file-upload') {
                    $links = [];
                    foreach ($value as $url) {
                        $safeUrl = e($url);
                        $links[] = "<a href='{$safeUrl}' target='_blank'>{$safeUrl}</a>";
                    }
                    $value = implode('<br>', $links);

                } else {
                    // checkbox / multi select
                    $value = e(implode(', ', $value));
                }

            } else {
                // string bình thường
                $value = e($value);
            }

            $formDataHtml .= "<p><strong>{$label}:</strong><br>{$value}</p>";
        }

        // ============================
        // XỬ LÝ DANH SÁCH EMAIL NHẬN THÔNG BÁO
        // ============================
        $defaultAdminEmail = get_option('admin_email') ?? '';
        $recipientEmails = [];

        // 1. Luôn thêm email Admin mặc định vào danh sách (nếu hợp lệ)
        if (!empty($defaultAdminEmail) && filter_var($defaultAdminEmail, FILTER_VALIDATE_EMAIL)) {
            $recipientEmails[] = $defaultAdminEmail;
        }

        // 2. Thêm các email từ notification_emails
        if (!empty($form->notification_emails)) {
            $rawEmails = preg_split('/[\s,]+/', $form->notification_emails);
            foreach ($rawEmails as $email) {
                $email = trim($email);
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $recipientEmails[] = $email;
                }
            }
        }

        // 3. Lọc trùng lặp email
        $recipientEmails = array_unique($recipientEmails);

        // ============================
        // GỬI EMAIL CHO KHÁCH HÀNG (GUEST)
        // ============================
        $customerEmail = $validated['email'] ?? null;
        if ($customerEmail) {
            // Tự động tìm tên khách hàng qua các key phổ biến
            $customerName = $validated['fullname'] 
                        ?? $validated['full_name'] 
                        ?? $validated['name'] 
                        ?? $validated['ho_ten'] 
                        ?? '';

            sendEmailUsingTemplate('contact-to-guest', $customerEmail, [
                'admin_email'  => $defaultAdminEmail,
                'full_name'    => $customerName,
                'submitted_at' => now()->format('d/m/Y H:i:s'),
            ]);
        }

        // ============================
        // GỬI EMAIL THÔNG BÁO CHO QUẢN TRỊ VIÊN
        // ============================
        foreach ($recipientEmails as $email) {
            sendEmailUsingTemplate('contact-to-admin', $email, [
                'form_title'   => $form->title,
                'form_data'    => $formDataHtml,
                'submitted_at' => now()->format('d/m/Y H:i:s'),
            ]);
        }
    }

    private function ensureGoogleSheetHeader(FormModel $form, GoogleSheetService $sheet): array
    {
        $service = $sheet->getService();

        $response = $service->spreadsheets_values->get(
            $form->google_sheet_id,
            $form->google_sheet_tab_name
        );

        $values = $response->getValues() ?? [];

        // Header mong muốn từ form
        $expected = array_map(fn($field) => $field['label'] ?? ($field['name'] ?? ''), $form->fields);
        $expected[] = 'Ngày gửi';

        if (empty($values)) {
            // Tab trống → append header
            $sheet->append($form->google_sheet_id, $form->google_sheet_tab_name, $expected);
            return $expected;
        }

        $header = $values[0];
        $mergedHeader = $header;

        // Merge header mới vào header cũ
        foreach ($expected as $col) {
            if (!in_array($col, $mergedHeader)) {
                $mergedHeader[] = $col; // thêm cột mới vào cuối
            }
        }

        // Update dòng 1 nếu có khác nhau
        if ($mergedHeader !== $header) {
            $body = new \Google\Service\Sheets\ValueRange([
                'values' => [$mergedHeader]
            ]);

            $service->spreadsheets_values->update(
                $form->google_sheet_id,
                $form->google_sheet_tab_name.'!1:1',
                $body,
                ['valueInputOption' => 'RAW']
            );
        }

        return $mergedHeader; // Trả về header hiện tại sau merge
    }

    private function buildGoogleSheetRowWithMergedHeader(array $mergedHeader, FormModel $form, array $validated): array
    {
        $row = [];

        foreach ($mergedHeader as $col) {
            if ($col === 'Ngày gửi' || $col === 'Submitted At') {
                $row[] = now()->format('d/m/Y H:i:s');
                continue;
            }

            // Tìm field tương ứng theo label
            $field = collect($form->fields)->first(fn($f) => ($f['label'] ?? $f['name'] ?? '') === $col);

            if ($field) {
                $name = $field['name'] ?? null;
                $value = $validated[$name] ?? '';
                if (is_array($value)) {
                    $value = implode(', ', $value);
                }
                $row[] = $value;
            } else {
                // Cột mới nhưng không có dữ liệu → để trống
                $row[] = '';
            }
        }

        return $row;
    }
}