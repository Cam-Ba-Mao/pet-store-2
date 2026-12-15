<!DOCTYPE html>
<html lang="vi">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
        <meta name="robots" content="noindex, nofollow">
        <title>Bảo trì</title>
        <!-- Favicon-->
        <link rel="icon" href="{{ upload_url(get_option('favicon')) }}" type="image/x-icon">
        <!-- Page specific CSS-->
        <link rel="stylesheet" href="{{ bm_admin_directory_uri('html/dist/css/bm-lib.css') }}">
        <link rel="stylesheet" href="{{ bm_admin_directory_uri('html/dist/css/maintenance.min.css') }}">
    </head>
    <body class="page-maintenance">
        <!-- START CONTENT-->
        <section class="bm-maintenance">
            <div class="bm-maintenance__wrap">
                @if(isset($error))
                    <div class="bm-notice">{{ $error }}</div>
                @endif
                <div class="bm-maintenance__inner">
                    <div class="bm-maintenance__image">
                        <img src="{{ bm_admin_directory_uri('html/dist/images/maintenance/maintenance-img.svg') }}" alt="maintenance">
                    </div>
                    <h1 class="bm-title">Website đang nâng cấp. </h1>
                    <div class="bm-maintenance__desc">Vui lòng quay lại sau.</div>
                    <button class="bm-maintenance__cta" aria-label="btn-unlock">
                        <img src="{{ bm_admin_directory_uri('html/dist/images/maintenance/maintenance-lock.svg') }}" alt="maintenance">
                    </button>
                </div>
            </div>
        </section>
        <!-- CLOSE CONTENT-->
        <div class="bm-modal" id="modalProtectedForm">
            <div class="bm-modal-dialog">
				<div class="bm-modal-content">
					<div class="bm-modal-head">
                        <h2>Đăng nhập</h2>
						<button class="bm-modal-close" type="button" aria-label="Close">
							<div class="bm-modal-close__icon"></div>
						</button>
					</div>
                    <div class="bm-modal-body">
                        <form action="/" method="POST">
                            @csrf
                            <div class="bm-field-container">
                                <div class="bm-field">
                                    <label class="bm-field-label" for="password_protected_pwd">Mật khẩu</label>
                                    <div class="bm-input-wrapper">                              
                                        <input class="bm-form-control" type="password" placeholder="Nhập mật khẩu" id="password_protected_pwd" name="password_protected_pwd" autocomplete="off" required="">
                                        <div class="eye-icon hide" id="togglePasswordLogin"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="bm-submit-container">
                                <button class="bm-submit" type="submit">Đăng nhập  </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <script src="{{ bm_admin_directory_uri('html/dist/js/bm-lib.js') }}"></script>
        <script src="{{ bm_admin_directory_uri('html/dist/js/maintenance.min.js') }}"></script>
    </body>
</html>