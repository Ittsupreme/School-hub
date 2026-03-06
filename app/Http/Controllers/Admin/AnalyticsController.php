<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Student;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    /**
     * School-wide analytics summary.
     */
    public function index(Request $request): JsonResponse
    {
        $schoolId = $request->user()->school_id;

        $totalStudents = Student::where('school_id', $schoolId)->count();

        $studentIds = Student::where('school_id', $schoolId)->pluck('id');

        $totalRevenue = Order::whereIn('seller_id', $studentIds)
            ->where('status', 'completed')
            ->sum('total_amount');

        $totalOrders = Order::whereIn('seller_id', $studentIds)
            ->where('status', 'completed')
            ->count();

        $topSellers = Student::with('user')
            ->where('school_id', $schoolId)
            ->orderByDesc('total_sales')
            ->limit(5)
            ->get(['id', 'user_id', 'student_number', 'seller_level', 'total_sales', 'seller_rating']);

        $topProducts = Product::whereIn('student_id', $studentIds)
            ->orderByDesc('sold_count')
            ->limit(5)
            ->get(['id', 'name', 'category', 'price', 'sold_count', 'student_id']);

        $recentOrders = Order::with(['buyer', 'product', 'seller.user'])
            ->whereIn('seller_id', $studentIds)
            ->latest()
            ->limit(10)
            ->get();

        return response()->json([
            'summary' => [
                'total_students' => $totalStudents,
                'total_revenue' => $totalRevenue,
                'total_orders' => $totalOrders,
            ],
            'top_sellers' => $topSellers,
            'top_products' => $topProducts,
            'recent_orders' => $recentOrders,
        ]);
    }
}
