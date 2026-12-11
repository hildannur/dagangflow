<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\UserChannel;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SaleController extends Controller
{
    /**
     * Menampilkan halaman penjualan.
     */
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $startDate = $request->query('start_date')
            ? Carbon::parse($request->query('start_date'))->startOfDay()
            : now()->startOfMonth();

        $endDate = $request->query('end_date')
            ? Carbon::parse($request->query('end_date'))->endOfDay()
            : now()->endOfMonth();

        $selectedPeriod = [
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
        ];

        $allSales = Sale::with('product')
            ->where('user_id', $userId)
            ->latest()
            ->get();

        $sales = $allSales->filter(function ($sale) use ($startDate, $endDate) {
            $saleDate = $sale->sale_date
                ? Carbon::parse($sale->sale_date)
                : $sale->created_at;

            return $saleDate->between($startDate, $endDate);
        });

        $products = Product::where('user_id', $userId)
            ->where('stock', '>', 0)
            ->latest()
            ->get();

        $todayRevenue = Sale::where('user_id', $userId)
            ->whereDate('sale_date', now()->toDateString())
            ->sum('gross_total');

        $monthRevenue = $sales->sum('gross_total');
        $platformFees = $sales->sum('platform_fee');
        $netRevenue = $sales->sum('net_total');

        return view('sales', compact(
            'sales',
            'products',
            'todayRevenue',
            'monthRevenue',
            'platformFees',
            'netRevenue',
            'selectedPeriod'
        ));
    }

    /**
     * Menyediakan data transaksi untuk frontend.
     */
    public function data(Request $request)
    {
        $userId = $request->user()->id;
        $search = trim((string) $request->query('search', ''));
        $channel = $request->query('channel');
        $sort = $request->query('sort', 'latest');

        $query = Sale::with('product')
            ->where('user_id', $userId)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('channel', 'like', "%{$search}%")
                        ->orWhere('status', 'like', "%{$search}%")
                        ->orWhere('note', 'like', "%{$search}%")
                        ->orWhereHas('product', function ($productQuery) use ($search) {
                            $productQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('category', 'like', "%{$search}%");
                        });
                });
            })
            ->when($channel, function ($query) use ($channel) {
                $query->where('channel', $channel);
            });

        if ($sort === 'gross_desc') {
            $query->orderByDesc('gross_total');
        } elseif ($sort === 'net_desc') {
            $query->orderByDesc('net_total');
        } elseif ($sort === 'qty_desc') {
            $query->orderByDesc('quantity');
        } else {
            $query->latest();
        }

        $sales = $query->paginate(10);

        $products = Product::where('user_id', $userId)
            ->where('stock', '>', 0)
            ->orderBy('name')
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'stock' => (int) $product->stock,
                    'selling_price' => (int) $product->selling_price,
                ];
            })
            ->values();

        // Channel historis tetap tersedia untuk filter transaksi lama.
        $channels = Sale::where('user_id', $userId)
            ->whereNotNull('channel')
            ->where('channel', '!=', '')
            ->select('channel')
            ->distinct()
            ->orderBy('channel')
            ->pluck('channel')
            ->values();

        return response()
            ->json([
                'data' => $sales->through(function ($sale) {
                    return [
                        'id' => $sale->id,
                        'product_id' => $sale->product_id,
                        'product_name' => $sale->product->name ?? 'Produk terhapus',
                        'channel' => $sale->channel,
                        'user_channel_id' => $sale->user_channel_id,

                        'quantity' => number_format((int) $sale->quantity, 0, ',', '.'),
                        'quantity_raw' => (int) $sale->quantity,

                        'selling_price' => 'Rp' . number_format((int) $sale->selling_price, 0, ',', '.'),
                        'selling_price_raw' => (int) $sale->selling_price,

                        'gross_total' => 'Rp' . number_format((int) $sale->gross_total, 0, ',', '.'),
                        'gross_total_raw' => (int) $sale->gross_total,

                        'platform_fee' => 'Rp' . number_format((int) $sale->platform_fee, 0, ',', '.'),
                        'platform_fee_raw' => (int) $sale->platform_fee,

                        'net_total' => 'Rp' . number_format((int) $sale->net_total, 0, ',', '.'),
                        'net_total_raw' => (int) $sale->net_total,

                        'status' => $sale->status,
                        'note' => $sale->note,

                        'sale_date' => $sale->sale_date
                            ? Carbon::parse($sale->sale_date)->format('d M Y')
                            : null,

                        'sale_date_raw' => $sale->sale_date
                            ? Carbon::parse($sale->sale_date)->format('Y-m-d')
                            : null,
                    ];
                })->items(),

                'products' => $products,
                'channels' => $channels,

                'meta' => [
                    'current_page' => $sales->currentPage(),
                    'last_page' => $sales->lastPage(),
                    'from' => $sales->firstItem(),
                    'to' => $sales->lastItem(),
                    'total' => $sales->total(),
                ],
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * Mencatat penjualan baru dan mengurangi stok.
     */
    public function store(Request $request)
    {
        $userId = $request->user()->id;

        $this->normalizeNumericInputs($request);

        $data = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where(
                    fn ($query) => $query->where('user_id', $userId)
                ),
            ],

            'channel' => ['required', 'string', 'max:255'],

            'user_channel_id' => [
                'nullable',
                'integer',
                Rule::exists('user_channels', 'id')->where(
                    fn ($query) => $query->where('user_id', $userId)
                ),
            ],

            'quantity' => ['required', 'integer', 'min:1'],
            'platform_fee' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string'],
            'sale_date' => ['nullable', 'date'],
        ]);

        $userChannel = !empty($data['user_channel_id'])
            ? UserChannel::where('user_id', $userId)
                ->findOrFail($data['user_channel_id'])
            : null;

        if ($userChannel) {
            $data['channel'] = $userChannel->name;
        }

        $quantity = (int) $data['quantity'];
        $platformFee = (int) ($data['platform_fee'] ?? 0);

        $created = DB::transaction(function () use (
            $data,
            $userId,
            $quantity,
            $platformFee,
            $userChannel
        ) {
            // Lock produk untuk mencegah stok terjual dua kali bersamaan.
            $product = Product::where('user_id', $userId)
                ->where('id', $data['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $product->stock < $quantity) {
                return false;
            }

            $sellingPrice = (int) $product->selling_price;
            $grossTotal = $sellingPrice * $quantity;
            $netTotal = $grossTotal - $platformFee;

            Sale::create([
                'user_id' => $userId,
                'product_id' => $product->id,
                'channel' => $data['channel'],
                'user_channel_id' => $userChannel?->id,

                'quantity' => $quantity,
                'selling_price' => $sellingPrice,
                'gross_total' => $grossTotal,
                'platform_fee' => $platformFee,
                'net_total' => $netTotal,

                'status' => $data['status'] ?? 'Selesai',
                'note' => $data['note'] ?? null,
                'sale_date' => $data['sale_date'] ?? now()->toDateString(),
            ]);

            $product->decrement('stock', $quantity);

            return true;
        }, 3);

        if (!$created) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Stok produk tidak cukup.',
                ], 422);
            }

            return back()->withErrors([
                'stock' => 'Stok produk tidak cukup.',
            ])->withInput();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Penjualan berhasil dicatat.',
            ]);
        }

        return redirect('/sales')->with('success', 'Penjualan berhasil dicatat.');
    }

    /**
     * Memperbarui transaksi dan menyesuaikan stok.
     */
    public function update(Request $request, Sale $sale)
    {
        $userId = $request->user()->id;

        abort_if((int) $sale->user_id !== (int) $userId, 403);

        $this->normalizeNumericInputs($request);

        $data = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where(
                    fn ($query) => $query->where('user_id', $userId)
                ),
            ],

            'channel' => ['required', 'string', 'max:255'],

            'user_channel_id' => [
                'nullable',
                'integer',
                Rule::exists('user_channels', 'id')->where(
                    fn ($query) => $query->where('user_id', $userId)
                ),
            ],

            'quantity' => ['required', 'integer', 'min:1'],
            'platform_fee' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string'],
            'sale_date' => ['nullable', 'date'],
        ]);

        // Pertahankan relasi lama jika form lama tidak mengirim ID channel.
        $userChannelId = array_key_exists('user_channel_id', $data)
            ? $data['user_channel_id']
            : $sale->user_channel_id;

        $userChannel = !empty($userChannelId)
            ? UserChannel::where('user_id', $userId)
                ->findOrFail($userChannelId)
            : null;

        if ($userChannel) {
            $data['channel'] = $userChannel->name;
        }

        $quantity = (int) $data['quantity'];
        $platformFee = (int) ($data['platform_fee'] ?? 0);

        $updated = DB::transaction(function () use (
            $sale,
            $data,
            $userId,
            $quantity,
            $platformFee,
            $userChannel
        ) {
            // Lock transaksi yang sedang diedit.
            $lockedSale = Sale::where('user_id', $userId)
                ->whereKey($sale->id)
                ->lockForUpdate()
                ->firstOrFail();

            $productIds = array_values(array_unique(array_filter([
                $lockedSale->product_id,
                $data['product_id'],
            ], fn ($id) => $id !== null)));

            // Lock produk dalam urutan ID untuk mengurangi risiko deadlock.
            $lockedProducts = Product::where('user_id', $userId)
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $newProduct = $lockedProducts->get($data['product_id']);

            if (!$newProduct) {
                abort(404, 'Produk tidak ditemukan.');
            }

            $oldProduct = $lockedSale->product_id
                ? $lockedProducts->get($lockedSale->product_id)
                : null;

            $oldQuantity = (int) $lockedSale->quantity;

            $sameProduct = $oldProduct
                && (int) $oldProduct->id === (int) $newProduct->id;

            if ($sameProduct) {
                // Kembalikan stok transaksi lama dalam perhitungan.
                $availableStock = (int) $newProduct->stock + $oldQuantity;

                if ($availableStock < $quantity) {
                    return false;
                }

                $newProduct->stock = $availableStock - $quantity;
                $newProduct->save();

            } else {
                if ((int) $newProduct->stock < $quantity) {
                    return false;
                }

                // Kembalikan stok produk sebelumnya.
                if ($oldProduct) {
                    $oldProduct->stock =
                        (int) $oldProduct->stock + $oldQuantity;

                    $oldProduct->save();
                }

                // Kurangi stok produk yang baru dipilih.
                $newProduct->stock =
                    (int) $newProduct->stock - $quantity;

                $newProduct->save();
            }

            $sellingPrice = (int) $newProduct->selling_price;
            $grossTotal = $sellingPrice * $quantity;
            $netTotal = $grossTotal - $platformFee;

            $lockedSale->update([
                'product_id' => $newProduct->id,
                'channel' => $data['channel'],
                'user_channel_id' => $userChannel?->id,

                'quantity' => $quantity,
                'selling_price' => $sellingPrice,
                'gross_total' => $grossTotal,
                'platform_fee' => $platformFee,
                'net_total' => $netTotal,

                'status' => $data['status'] ?? 'Selesai',
                'note' => $data['note'] ?? null,
                'sale_date' => $data['sale_date'] ?? now()->toDateString(),
            ]);

            return true;
        }, 3);

        if (!$updated) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Stok produk tidak cukup untuk perubahan penjualan.',
                ], 422);
            }

            return back()->withErrors([
                'stock' => 'Stok produk tidak cukup untuk perubahan penjualan.',
            ])->withInput();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Penjualan berhasil diperbarui.',
            ]);
        }

        return redirect('/sales')->with('success', 'Penjualan berhasil diperbarui.');
    }

    /**
     * Menghapus transaksi dan mengembalikan stok.
     */
    public function destroy(Request $request, Sale $sale)
    {
        $userId = $request->user()->id;

        abort_if((int) $sale->user_id !== (int) $userId, 403);

        DB::transaction(function () use ($sale, $userId) {
            $lockedSale = Sale::where('user_id', $userId)
                ->whereKey($sale->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedSale->product_id) {
                $product = Product::where('user_id', $userId)
                    ->where('id', $lockedSale->product_id)
                    ->lockForUpdate()
                    ->first();

                if ($product) {
                    $product->increment(
                        'stock',
                        (int) $lockedSale->quantity
                    );
                }
            }

            $lockedSale->delete();
        }, 3);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Penjualan berhasil dihapus dan stok dikembalikan.',
            ]);
        }

        return redirect('/sales')->with(
            'success',
            'Penjualan berhasil dihapus dan stok dikembalikan.'
        );
    }

    /**
     * Mengekspor transaksi ke CSV.
     */
    public function export(Request $request)
    {
        $userId = $request->user()->id;

        $startDate = $request->query('start_date')
            ? Carbon::parse($request->query('start_date'))->startOfDay()
            : now()->startOfMonth();

        $endDate = $request->query('end_date')
            ? Carbon::parse($request->query('end_date'))->endOfDay()
            : now()->endOfMonth();

        $sales = Sale::with('product')
            ->where('user_id', $userId)
            ->latest()
            ->get()
            ->filter(function ($sale) use ($startDate, $endDate) {
                $saleDate = $sale->sale_date
                    ? Carbon::parse($sale->sale_date)
                    : $sale->created_at;

                return $saleDate->between($startDate, $endDate);
            });

        $grossRevenue = $sales->sum('gross_total');
        $platformFees = $sales->sum('platform_fee');
        $netRevenue = $sales->sum('net_total');
        $totalTransactions = $sales->count();

        $fileName = 'transaksi-dagangflow-'
            . $startDate->format('Y-m-d')
            . '-to-'
            . $endDate->format('Y-m-d')
            . '.csv';

        return response()->streamDownload(function () use (
            $sales,
            $startDate,
            $endDate,
            $grossRevenue,
            $platformFees,
            $netRevenue,
            $totalTransactions
        ) {
            $handle = fopen('php://output', 'w');

            // BOM UTF-8 agar CSV terbaca baik oleh Microsoft Excel.
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, ['EXPORT TRANSAKSI DAGANGFLOW']);

            fputcsv($handle, [
                'Periode',
                $startDate->format('d M Y')
                    . ' - '
                    . $endDate->format('d M Y'),
            ]);

            fputcsv($handle, []);

            fputcsv($handle, ['RINGKASAN TRANSAKSI']);
            fputcsv($handle, ['Total Transaksi', $totalTransactions]);
            fputcsv($handle, ['Total Omzet', $grossRevenue]);
            fputcsv($handle, ['Total Biaya Platform', $platformFees]);
            fputcsv($handle, ['Total Uang Bersih', $netRevenue]);

            fputcsv($handle, []);
            fputcsv($handle, ['DETAIL TRANSAKSI']);

            fputcsv($handle, [
                'Tanggal',
                'Kode Transaksi',
                'Produk',
                'Channel',
                'Jumlah Terjual',
                'Harga Jual',
                'Omzet Kotor',
                'Biaya Platform',
                'Uang Bersih',
                'Status',
                'Catatan',
            ]);

            foreach ($sales as $sale) {
                $saleDate = $sale->sale_date
                    ? Carbon::parse($sale->sale_date)
                    : $sale->created_at;

                fputcsv($handle, [
                    $saleDate->format('d M Y'),
                    'TRX-' . str_pad($sale->id, 4, '0', STR_PAD_LEFT),
                    $sale->product->name ?? 'Produk terhapus',
                    $sale->channel,
                    $sale->quantity,
                    $sale->selling_price,
                    $sale->gross_total,
                    $sale->platform_fee,
                    $sale->net_total,
                    $sale->status,
                    $sale->note ?? '-',
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Membersihkan input angka dari format seperti Rp dan titik ribuan.
     */
    private function normalizeNumericInputs(Request $request): void
    {
        $quantity = preg_replace(
            '/\D/',
            '',
            (string) $request->input('quantity', '')
        );

        $platformFeeInput = $request->input('platform_fee');

        $platformFee = ($platformFeeInput === null || $platformFeeInput === '')
            ? null
            : preg_replace('/\D/', '', (string) $platformFeeInput);

        $request->merge([
            'quantity' => $quantity,
            'platform_fee' => $platformFee,
        ]);
    }
}
