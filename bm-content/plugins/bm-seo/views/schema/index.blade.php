@extends('admin::layouts.admin_layout')
@section('title', 'Cấu hình Schema Markup')

@section('content')
    <div class="bm-admin-title"> 
        <h1>Cấu hình Cấu trúc Dữ liệu (Schema JSON-LD)</h1>
    </div>
    <div class="bm-admin-content">
        {!! bm_admin_notice() !!}
        
        <form action="{{ admin_url(TAXONOMY, 'schema') }}" method="POST" accept-charset="utf-8">
            @csrf
            <table class="bm-form-table">
                <!-- 1. Chọn loại đối tượng -->
                <tr>
                    <th scope="row">
                        <label for="site_schema_type">Đại diện Website (Site Representation)</label>
                    </th>
                    <td>
                        <select name="bm_seo_site_schema_type" id="site_schema_type" class="bm-input">
                            <option value="Organization" {{ $siteType === 'Organization' ? 'selected' : '' }}>Tổ chức / Doanh nghiệp (Organization)</option>
                            <option value="Person" {{ $siteType === 'Person' ? 'selected' : '' }}>Cá nhân (Person)</option>
                        </select>
                        <p class="bm-description">Chọn loại đối tượng sở hữu website này để Google hiển thị Sơ đồ Tri thức (Knowledge Graph).</p>
                    </td>
                </tr>

                <!-- 2. Thông tin chung -->
                <tr>
                    <th scope="row">
                        <label for="schema_org_name">Tên Tổ chức / Tác giả</label>
                    </th>
                    <td>
                        <input type="text" name="bm_seo_schema_org_name" id="schema_org_name" value="{{ $orgName }}" class="bm-input" placeholder="Ví dụ: Jonathan M. Pham">
                        <p class="bm-description">Tên chính hiển thị trong thuộc tính publisher/author.</p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label>Logo / Ảnh đại diện</label>
                    </th>
                    <td>
                        {!! form_field_upload('bm_seo_schema_org_logo', $orgLogo ?? '') !!}
                        <p class="bm-description">Ảnh Logo (Organization) hoặc Ảnh đại diện cá nhân (Person).</p>
                    </td>
                </tr>

                <!-- 3. CẤU HÌNH BỔ SUNG DÀNH RIÊNG CHO PERSON -->
                <tbody id="person_schema_fields" style="{{ $siteType === 'Person' ? '' : 'display: none;' }}">
                    <tr>
                        <th colspan="2" style="padding-top: 20px;">
                            <h3 style="margin:0; border-bottom: 1px solid #ccc; padding-bottom: 8px;">Cấu hình Entity Cá nhân (E-E-A-T Person Schema)</h3>
                        </th>
                    </tr>

                    <tr>
                        <th scope="row"><label for="schema_person_job_title">Chức danh / Nghề nghiệp</label></th>
                        <td>
                            <input type="text" name="bm_seo_schema_person_job_title" id="schema_person_job_title" value="{{ $jobTitle }}" class="bm-input" placeholder="Ví dụ: Web Developer & SEO Specialist">
                        </td>
                    </tr>

                    <tr>
                        <th scope="row"><label for="schema_person_birth_date">Ngày sinh</label></th>
                        <td>
                            <input type="date" name="bm_seo_schema_person_birth_date" id="schema_person_birth_date" value="{{ $birthDate }}" class="bm-input">
                        </td>
                    </tr>

                    <tr>
                        <th scope="row"><label for="schema_person_alt_names">Tên gọi khác (Additional Names)</label></th>
                        <td>
                            <textarea name="bm_seo_schema_person_alt_names" id="schema_person_alt_names" rows="3" class="bm-input" placeholder="Mỗi tên một dòng, ví dụ:&#10;Đăng Khoa&#10;Jonathan Pham">{{ $altNames }}</textarea>
                            <p class="bm-description">Các biệt danh, tên khác mà Google có thể dùng để định danh bạn.</p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row"><label for="schema_person_bio">Tiểu sử (Biography / Description)</label></th>
                        <td>
                            <textarea name="bm_seo_schema_person_bio" id="schema_person_bio" rows="4" class="bm-input" placeholder="Mô tả chi tiết về bản thân...">{{ $personBio }}</textarea>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="schema_person_same_as">Mạng xã hội & Profile Links (sameAs)</label>
                        </th>
                        <td>
                            <textarea name="bm_seo_schema_person_same_as" id="schema_person_same_as" rows="5" class="bm-input" placeholder="Mỗi URL một dòng:&#10;https://www.facebook.com/username&#10;https://www.linkedin.com/in/username&#10;https://www.wikidata.org/wiki/Q...&#10;https://www.google.com/search?kgmid=/g/11...">{{ $sameAs }}</textarea>
                            <p class="bm-description">Quan trọng! Link LinkedIn, Facebook, Wikipedia, hoặc Google Knowledge Graph ID (kgmid) để xác minh Entity.</p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row"><label for="schema_person_knows_about">Lĩnh vực chuyên môn (knowsAbout)</label></th>
                        <td>
                            <input type="text" name="bm_seo_schema_person_knows_about" id="schema_person_knows_about" value="{{ $knowsAbout }}" class="bm-input" placeholder="Web Development, PHP, Laravel, SEO">
                            <p class="bm-description">Phân tách các kỹ năng/chủ đề bằng dấu phẩy (,).</p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row"><label for="schema_person_languages">Ngôn ngữ thông thạo (knowsLanguage)</label></th>
                        <td>
                            <input type="text" name="bm_seo_schema_person_languages" id="schema_person_languages" value="{{ $languages }}" class="bm-input" placeholder="Vietnamese, English">
                            <p class="bm-description">Phân tách các ngôn ngữ bằng dấu phẩy (,).</p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row"><label for="schema_person_slogan">Slogan thương hiệu</label></th>
                        <td>
                            <input type="text" name="bm_seo_schema_person_slogan" id="schema_person_slogan" value="{{ $slogan }}" class="bm-input" placeholder="Khám phá con người đích thực - Sống có mục đích.">
                        </td>
                    </tr>

                    <tr>
                        <th scope="row"><label for="schema_person_brand_desc">Mô tả Brand cá nhân</label></th>
                        <td>
                            <textarea name="bm_seo_schema_person_brand_desc" id="schema_person_brand_desc" rows="2" class="bm-input" placeholder="Mô tả ngắn gọn về thương hiệu cá nhân...">{{ $brandDesc }}</textarea>
                        </td>
                    </tr>
                </tbody>

                <!-- Submit Button -->
                <tr>
                    <th scope="row"></th>
                    <td style="padding-top: 20px;">
                        <button type="submit" class="bm-btn-submit">Cập nhật cấu hình</button>
                    </td>
                </tr>
            </table>
        </form>
    </div>

    <!-- Script tự động Ẩn/Hiện nhóm cấu hình Person -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selectType = document.getElementById('site_schema_type');
            const personFields = document.getElementById('person_schema_fields');

            function togglePersonFields() {
                if (selectType.value === 'Person') {
                    personFields.style.display = '';
                } else {
                    personFields.style.display = 'none';
                }
            }

            selectType.addEventListener('change', togglePersonFields);
        });
    </script>
@endsection