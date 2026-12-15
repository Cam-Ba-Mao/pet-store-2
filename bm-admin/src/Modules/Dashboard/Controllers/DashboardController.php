<?php
namespace BmAdmin\Modules\Dashboard\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use BmAdmin\Core\Controllers\BaseController;
use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use BmAdmin\Modules\Dashboard\Models\StatisticsVisit;
use BmAdmin\Modules\Dashboard\Models\StatisticsVisitor;
use BmAdmin\Modules\User\Models\BmUser;
use BmAdmin\Modules\Post\Models\PostModel;
use BmAdmin\Modules\Page\Models\PageModel;
use BmAdmin\Modules\Comment\Models\CommentModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use BmAdmin\Core\Services\BmAuth;

class DashboardController extends BaseController
{
    public function index(Request $request) {
        $userAgent = $request->userAgent();
        
        $serverInfo = [
            'domain' => $_SERVER['HTTP_HOST'] ?? '',
            'php_version' => phpversion(),
            'mysql_version' => $this->getMysqlVersion(),
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? '',
            'client_ip' => $request->ip(),
            'client_browser' => get_browser_full($userAgent),
            'os' => get_os_device_full($userAgent),
            'server_ip' => $_SERVER['SERVER_ADDR'] ?? gethostbyname($_SERVER['SERVER_NAME'] ?? ''),
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time') . 's',
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'laravel_version' => app()->version(),
            'app_env' => config('app.env'),
            'timezone' => config('app.timezone'),
            'disk_free' => round(disk_free_space(base_path()) / 1024 / 1024 / 1024, 2) . ' GB',
        ];

        // Admin log
        $adminLog = DB::table('bm_admin_logs')->orderByDesc('created_at')->limit(10)->get();

        // Thống kê theo ngày: 30 ngày gần nhất
        $visitStats = StatisticsVisit::orderBy('date', 'asc')
            ->where('date', '>=', Carbon::now()->subDays(30)->format('Y-m-d'))
            ->get(['date', 'guest', 'visit']);

        // Khách truy cập nhiều nhất
        $topVisitors = StatisticsVisitor::orderByDesc('total_visit')->limit(10)->get();
        
        // 1. Đếm dữ liệu cho các chỉ số mặc định
        $postCount = PostModel::count();
        $pageCount = PageModel::count();
        $commentCount = class_exists(CommentModel::class) ? CommentModel::count() : 0;
        $userCount = BmUser::count();

        // 2. Định nghĩa mảng 4 items mặc định ban đầu
        $statItems = [
            'page' => [
                'count' => $pageCount,
                'label' => __('page::page.Trang'),
                'bg_class' => 'bg-yellow',
                'icon' => 'fa fa-file-text',
                'url' => admin_url('page', 'index'),
            ],
            'post' => [
                'count' => $postCount,
                'label' => __('post::post.Bài viết'),
                'bg_class' => 'bg-green',
                'icon' => 'fa-solid fa-thumb-tack',
                'url' => admin_url('post', 'index'),
            ],
            'comment' => [
                'count' => $commentCount,
                'label' => __('comment::comment.Bình luận'),
                'bg_class' => 'bg-aqua',
                'icon' => 'fa fa-comments',
                'url' => admin_url('comment', 'index'),
            ],
            'user' => [
                'count' => $userCount,
                'label' => __('user::user.Người dùng'),
                'bg_class' => 'bg-red',
                'icon' => 'fa fa-users',
                'url' => admin_url('user', 'index'),
            ],
        ];

        $statItems = apply_filters('dashboard_stat_counters', $statItems);
        $statItems = array_slice($statItems, 0, 4);

        // Lấy thông tin user
        $user = BmAuth::user();
        $userName = $user ? $user->display_name : (session('user_name') ?? 'Khách');
        $lastLogin = $user?->last_login;

        $date = $lastLogin ? \Carbon\Carbon::parse($lastLogin)->format('d/m/Y') : null;
        $time = $lastLogin ? \Carbon\Carbon::parse($lastLogin)->format('H:i') : null;
        
        return view('dashboard::index', compact(
            'serverInfo', 'visitStats', 'topVisitors', 
            'adminLog', 'statItems', 'userName', 'date', 'time'
        ));
    }

    protected function getMysqlVersion()
    {
        try {
            return \DB::selectOne('SELECT VERSION() as version')->version;
        } catch (\Exception $e) {
            return 'Không xác định';
        }
    }
}