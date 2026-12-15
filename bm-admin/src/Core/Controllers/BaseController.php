<?php
namespace BmAdmin\Core\Controllers;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Routing\Controller;
use \Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class BaseController extends Controller
{
    protected function view($name, $data = [])
    {
        if (! str_contains($name, '::') ) {
            $name = PAGENOW . "::{$name}";
        }

        return view($name, compact('data'));
    }
    
    // Xây cây cha - con từ danh sách
    protected function buildTree($pages, $parentId = null, $showTrash = false, $orderBy = 'created_at', $order = 'desc')
    {
        $tree = [];

        // 1. Sắp xếp toàn bộ Collection ngay từ đầu theo orderby được truyền xuống
        if (strtolower($order) === 'desc') {
            $pages = $pages->sortByDesc($orderBy);
        } else {
            $pages = $pages->sortBy($orderBy);
        }

        // 2. Lọc chính xác các phần tử thuộc parent_id hiện tại
        // Dùng so sánh nghiêm ngặt (strict) để tránh nhầm lẫn giữa 0 và null
        $currentLevelItems = $pages->where('parent_id', $parentId);

        foreach ($currentLevelItems as $page) {
            // Đệ quy lấy danh sách con của page hiện tại
            $children = $this->buildTree($pages, $page->id, $showTrash, $orderBy, $order); 

            // Nếu không show trash và page bị trash → bỏ qua (nhưng vẫn merge con vào nếu có)
            if (!$showTrash && isset($page->status) && $page->status === 'trash') {
                $tree = array_merge($tree, $children);
                continue;
            }
            
            // Nếu không bị trash, gán con và thêm vào cây
            $page->children = $children;
            $tree[] = $page;
        }

        return $tree;
    }

    // Cập nhật lại cả hàm buildFlatList để truyền giá trị root đầu tiên là null
    protected function buildFlatList($pages, $orderBy = 'created_at', $order = 'desc')
    {
        // Truyền null làm gốc thay vì 0
        $tree = $this->buildTree($pages, null, false, $orderBy, $order);
        $items = [];
        $this->flattenTree($tree, $items);
        return $items;
    }

    // Chuyển cây thành mảng phẳng, có level
    protected function flattenTree($nodes, &$items, $level = 0)
    {
        foreach ($nodes as $node) {
            $node->level = $level;
            $items[] = $node;

            if (!empty($node->children)) {
                $this->flattenTree($node->children, $items, $level + 1);
            }
        }
    }

    // Chuyển dữ liệu từ POST sang GET bằng redirect
    protected function redirectPostToGet($request, array $keys = [], $defaults = [], $baseUrl = null)
    {
        if ($request->isMethod('post')) {
            $query = [];

            foreach ($keys as $key) {
                if ($request->filled($key)) {
                    $query[$key] = $request->input($key);

                    // Lưu session flash cho keyword (nếu cần hiển thị lại)
                    if ($key === 'keyword') {
                        session()->flash('search', $request->input($key));
                    }
                }
            }

            if ($request->has('orders')) {
                $query['orders'] = $request->input('orders');
            }

            // Giá trị mặc định bổ sung
            foreach ($defaults as $key => $value) {
                $query[$key] = $query[$key] ?? $value;
            }

            // Nếu có truyền $baseUrl tùy chỉnh thì redirect về đó, không thì dùng admin_url mặc định
            if ($baseUrl) {
                return redirect($baseUrl . '?' . http_build_query($query));
            }

            return redirect(admin_url(TAXONOMY, TYPENOW, $query));
        }

        return null;
    }
}
