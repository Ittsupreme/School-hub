<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Services\MpesaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function __construct(private MpesaService $mpesa) {}

    /**
     * Public marketplace — browse all active products.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['student.user'])
            ->where('status', '!=', 'sold_out');

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('min_price')) {
            $query->where('price', '>=', $request->min_price);
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', $request->max_price);
        }

        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        $products = $query->latest()->paginate(20);

        return response()->json($products);
    }

    /**
     * Get the authenticated student's own listings.
     */
    public function myProducts(Request $request): JsonResponse
    {
        $student = $request->user()->student;

        if (!$student) {
            return response()->json(['message' => 'Student profile not found.'], 404);
        }

        $products = Product::where('student_id', $student->id)->latest()->get();

        return response()->json(['products' => $products]);
    }

    /**
     * Create a new product listing.
     */
    public function store(Request $request): JsonResponse
    {
        $student = $request->user()->student;

        if (!$student) {
            return response()->json(['message' => 'Student profile not found.'], 404);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0.01',
            'stock' => 'required|integer|min:0',
            'category' => 'required|in:digital,food,crafts,tech,stationery,other',
        ]);

        $stock = $request->stock;
        $status = match(true) {
            $stock <= 0 => 'sold_out',
            $stock <= 5 => 'low_stock',
            default => 'active',
        };

        $product = Product::create([
            ...$request->only(['name', 'description', 'price', 'stock', 'category']),
            'student_id' => $student->id,
            'status' => $status,
        ]);

        return response()->json(['message' => 'Product listed.', 'product' => $product], 201);
    }

    /**
     * Update own product listing.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $student = $request->user()->student;
        $product = Product::where('student_id', $student->id)->findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'price' => 'sometimes|numeric|min:0.01',
            'stock' => 'sometimes|integer|min:0',
            'category' => 'sometimes|in:digital,food,crafts,tech,stationery,other',
        ]);

        $product->update($request->only(['name', 'description', 'price', 'stock', 'category']));
        $product->refreshStatus();

        return response()->json(['message' => 'Product updated.', 'product' => $product]);
    }

    /**
     * Delete own product listing.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $student = $request->user()->student;
        $product = Product::where('student_id', $student->id)->findOrFail($id);
        $product->delete();

        return response()->json(['message' => 'Product removed.']);
    }

    /**
     * Purchase a product — initiates M-Pesa STK Push.
     */
    public function purchase(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
            'phone' => 'required|string',
        ]);

        $product = Product::with('student')->findOrFail($id);
        $buyer = $request->user();

        if ($product->stock < $request->quantity) {
            return response()->json(['message' => 'Insufficient stock.'], 422);
        }

        if ($product->status === 'sold_out') {
            return response()->json(['message' => 'This product is sold out.'], 422);
        }

        if ($buyer->student && $buyer->student->id === $product->student_id) {
            return response()->json(['message' => 'You cannot purchase your own product.'], 422);
        }

        $totalAmount = $product->price * $request->quantity;

        $order = DB::transaction(function () use ($product, $buyer, $request, $totalAmount) {
            $order = Order::create([
                'buyer_id' => $buyer->id,
                'seller_id' => $product->student_id,
                'product_id' => $product->id,
                'quantity' => $request->quantity,
                'total_amount' => $totalAmount,
                'status' => 'pending',
            ]);

            // Decrement stock immediately (reserve stock)
            $product->decrement('stock', $request->quantity);
            $product->refreshStatus();

            return $order;
        });

        // Initiate M-Pesa STK Push
        try {
            $stkResponse = $this->mpesa->stkPush($request->phone, $totalAmount, $order->id);

            $checkoutId = $stkResponse['CheckoutRequestID'] ?? null;
            if ($checkoutId) {
                $order->update(['mpesa_checkout_id' => $checkoutId]);
            }

            return response()->json([
                'message' => 'Payment initiated. Check your phone for M-Pesa prompt.',
                'order_id' => $order->id,
                'amount' => $totalAmount,
                'checkout_request_id' => $checkoutId,
            ], 202);
        } catch (\Throwable $e) {
            // Roll back stock if payment initiation fails
            $product->increment('stock', $request->quantity);
            $product->refreshStatus();
            $order->update(['status' => 'failed']);

            return response()->json(['message' => 'Payment initiation failed. Please try again.'], 500);
        }
    }
}
