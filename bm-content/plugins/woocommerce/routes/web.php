<?php
if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\Route;
use BmContent\Plugins\Woocommerce\Controllers\ProductController;
use BmContent\Plugins\Woocommerce\Controllers\ProductSetting;
use BmContent\Plugins\Woocommerce\Controllers\ProductCategoryController;
use BmContent\Plugins\Woocommerce\Controllers\ProductAttributesController;
use BmContent\Plugins\Woocommerce\Controllers\ProductAttributeValueController;
use BmContent\Plugins\Woocommerce\Controllers\CouponController;
use BmContent\Plugins\Woocommerce\Controllers\PaymentMethodController;
use BmContent\Plugins\Woocommerce\Controllers\OrderController;

// Lưu ý: Route group này đã được bọc sẵn tiền tố 'bm-admin' và middleware từ ServiceProvider của bạn

Route::prefix('product')->group(function () {
    // Danh sách sản phẩm
    Route::match(['GET', 'POST'], '/', [ProductController::class, 'index']);
    
    // Tạo sản phẩm
    Route::get('/create', [ProductController::class, 'create']);
    Route::post('/store', [ProductController::class, 'store']);
    
    // Sửa / Cập nhật
    Route::get('/edit/{id}', [ProductController::class, 'edit']);
    Route::match(['POST', 'PUT'], '/update/{id}', [ProductController::class, 'update']);
    
    // Xóa
    Route::match(['POST', 'DELETE'], '/delete/{id}', [ProductController::class, 'delete']);
    
    // Các action đặc thù của Product (Ví dụ: tạo biến thể sản phẩm)
    Route::post('/generateVariations/{id}/', [ProductController::class, 'generateVariations']);
    Route::match(['GET', 'POST'], '/setting', [ProductSetting::class, 'index']);
});

Route::prefix('product')->group(function () {
    // Danh mục sản phẩm
    Route::match(['GET', 'POST'], '/category', [ProductCategoryController::class, 'index']);

    // Tạo Danh mục sản phẩm
    Route::post('/category/store', [ProductCategoryController::class, 'store']);
    
    // Sửa / Cập nhật
    Route::get('/category/edit/{id}', [ProductCategoryController::class, 'edit']);
    Route::match(['POST', 'PUT'], '/category/update/{id}', [ProductCategoryController::class, 'update']);
    
    // Xóa
    Route::match(['POST', 'DELETE'], '/category/delete/{id}', [ProductCategoryController::class, 'delete']);    
});

Route::prefix('product')->group(function () {
    // Danh sách thuộc tính
    Route::match(['GET', 'POST'], '/attributes', [ProductAttributesController::class, 'index']);

    // Tạo thuộc tính
    Route::post('/attributes/store', [ProductAttributesController::class, 'store']);
    
    // Sửa / Cập nhật
    Route::get('/attributes/edit/{id}', [ProductAttributesController::class, 'edit']);
    Route::match(['POST', 'PUT'], '/attributes/update/{id}', [ProductAttributesController::class, 'update']);
    
    // Xóa
    Route::match(['POST', 'DELETE'], '/attributes/delete/{id}', [ProductAttributesController::class, 'delete']);    
});

Route::prefix('product')->group(function () {
    // 1. Đưa các route có path cố định (static path) lên ĐẦU
    // Sửa / Cập nhật
    Route::get('/attributes/value/edit', [ProductAttributeValueController::class, 'edit']);
    Route::match(['POST', 'PUT'], '/attributes/value/update', [ProductAttributeValueController::class, 'update']);
    
    // Tạo giá trị thuộc tính
    Route::post('/attributes/value/store', [ProductAttributeValueController::class, 'store']);
    
    // Xóa
    Route::match(['POST', 'DELETE'], '/attributes/value/delete', [ProductAttributeValueController::class, 'delete']);   

    // 2. Đưa các route có chứa tham số động {id} xuống CUỐI CÙNG
    // Danh sách giá trị thuộc tính
    Route::match(['GET', 'POST'], '/attributes/value/{id}', [ProductAttributeValueController::class, 'index']);
});

Route::prefix('coupon')->group(function () {
    // Danh sách sản phẩm
    Route::match(['GET', 'POST'], '/', [CouponController::class, 'index']);
    
    // Tạo sản phẩm
    Route::get('/create', [CouponController::class, 'create']);
    Route::post('/store', [CouponController::class, 'store']);
    
    // Sửa / Cập nhật
    Route::get('/edit/{id}', [CouponController::class, 'edit']);
    Route::match(['POST', 'PUT'], '/update/{id}', [CouponController::class, 'update']);
    
    // Xóa
    Route::match(['POST', 'DELETE'], '/delete/{id}', [CouponController::class, 'delete']);
    
    // Các action đặc thù của Product (Ví dụ: tạo biến thể sản phẩm)
    Route::post('/generateVariations/{id}/', [CouponController::class, 'generateVariations']);
});

Route::prefix('payment-method')->group(function () {
    // Danh sách sản phẩm
    Route::match(['GET', 'POST'], '/', [PaymentMethodController::class, 'index']);
    
    // Tạo sản phẩm
    Route::get('/create', [PaymentMethodController::class, 'create']);
    Route::post('/store', [PaymentMethodController::class, 'store']);
    
    // Sửa / Cập nhật
    Route::get('/edit/{id}', [PaymentMethodController::class, 'edit']);
    Route::match(['POST', 'PUT'], '/update/{id}', [PaymentMethodController::class, 'update']);
    
    // Xóa
    Route::match(['POST', 'DELETE'], '/delete/{id}', [PaymentMethodController::class, 'delete']);
    
    // Các action đặc thù của Product (Ví dụ: tạo biến thể sản phẩm)
    Route::post('/generateVariations/{id}/', [PaymentMethodController::class, 'generateVariations']);
});

Route::prefix('order')->group(function () {
    // Danh sách sản phẩm
    Route::match(['GET', 'POST'], '/', [OrderController::class, 'index']);
    
    // Tạo sản phẩm
    Route::get('/create', [OrderController::class, 'create']);
    Route::post('/store', [OrderController::class, 'store']);
    
    // Sửa / Cập nhật
    Route::get('/edit/{id}', [OrderController::class, 'edit']);
    Route::match(['POST', 'PUT'], '/update/{id}', [OrderController::class, 'update']);
    
    // Xóa
    Route::match(['POST', 'DELETE'], '/delete/{id}', [OrderController::class, 'delete']);
    
    // Các action đặc thù của Product (Ví dụ: tạo biến thể sản phẩm)
    Route::post('/generateVariations/{id}/', [OrderController::class, 'generateVariations']);
});
