<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\SuperadminSupportController;
use App\Http\Controllers\BiodataController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\OwnerSupportController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use App\Http\Controllers\ChannelController;

Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Auth Pages
|--------------------------------------------------------------------------
*/

Route::get('/login', function () {
    return view('auth.login');
})->middleware('guest')->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (Auth::attempt($credentials, $request->boolean('remember'))) {
        $request->session()->regenerate();

        $request->user()->update([
            'last_login_at' => now(),
        ]);

        if ($request->user()->role === 'superadmin') {
            return redirect('/admin/dashboard');
        }

        return redirect('/dashboard');
    }

    return back()->withErrors([
        'email' => 'Email atau password salah.',
    ])->onlyInput('email');
})->middleware('guest');

Route::post('/demo-login', function (Request $request) {
    $demoUser = User::firstOrCreate(
        ['email' => 'demo@dagangflow.test'],
        [
            'name' => 'Demo Owner',
            'business_name' => 'Kopi Demo Nusantara',
            'business_type' => 'Food & Beverage',
            'password' => Hash::make(Str::random(40)),
        ]
    );

    if (Product::where('user_id', $demoUser->id)->count() === 0) {
        $kopiSusu = Product::create([
            'user_id' => $demoUser->id,
            'name' => 'Kopi Susu Aren',
            'category' => 'Minuman',
            'selling_price' => 18000,
            'cost_price' => 9000,
            'stock' => 120,
            'low_stock_limit' => 10,
        ]);

        $esCoklat = Product::create([
            'user_id' => $demoUser->id,
            'name' => 'Es Coklat Premium',
            'category' => 'Minuman',
            'selling_price' => 16000,
            'cost_price' => 7500,
            'stock' => 85,
            'low_stock_limit' => 10,
        ]);

        $rotiBakar = Product::create([
            'user_id' => $demoUser->id,
            'name' => 'Roti Bakar Coklat Keju',
            'category' => 'Makanan',
            'selling_price' => 22000,
            'cost_price' => 11000,
            'stock' => 60,
            'low_stock_limit' => 8,
        ]);

        $demoSales = [
            [$kopiSusu, 'Shopee', 8, 6000, 'Selesai', now()->subDays(1)->toDateString()],
            [$kopiSusu, 'GrabFood', 5, 7500, 'Selesai', now()->subDays(2)->toDateString()],
            [$esCoklat, 'TikTok Shop', 6, 5000, 'Selesai', now()->subDays(3)->toDateString()],
            [$rotiBakar, 'WhatsApp', 4, 0, 'Selesai', now()->subDays(4)->toDateString()],
            [$esCoklat, 'Offline', 7, 0, 'Selesai', now()->subDays(5)->toDateString()],
            [$kopiSusu, 'Website', 3, 0, 'Selesai', now()->subDays(6)->toDateString()],
        ];

        foreach ($demoSales as [$product, $channel, $quantity, $platformFee, $status, $saleDate]) {
            $grossTotal = $product->selling_price * $quantity;
            $netTotal = $grossTotal - $platformFee;

            Sale::create([
                'user_id' => $demoUser->id,
                'product_id' => $product->id,
                'channel' => $channel,
                'quantity' => $quantity,
                'selling_price' => $product->selling_price,
                'gross_total' => $grossTotal,
                'platform_fee' => $platformFee,
                'net_total' => $netTotal,
                'status' => $status,
                'note' => 'Data contoh akun demo',
                'sale_date' => $saleDate,
            ]);

            $product->decrement('stock', $quantity);
        }

        $expense = Expense::create([
            'user_id' => $demoUser->id,
            'category' => 'Bahan Baku',
            'amount' => 350000,
            'payment_method' => 'Transfer',
            'note' => 'Belanja bahan kopi, susu, coklat, dan roti',
            'expense_date' => now()->subDays(2)->toDateString(),
        ]);

        Expense::create([
            'user_id' => $demoUser->id,
            'category' => 'Packaging',
            'amount' => 150000,
            'payment_method' => 'Cash',
            'note' => 'Cup, plastik, sedotan, dan stiker',
            'expense_date' => now()->subDays(3)->toDateString(),
        ]);

        Expense::create([
            'user_id' => $demoUser->id,
            'category' => 'Iklan',
            'amount' => 200000,
            'payment_method' => 'E-Wallet',
            'note' => 'Promosi marketplace dan konten sosial media',
            'expense_date' => now()->subDays(4)->toDateString(),
        ]);

        Expense::create([
            'user_id' => $demoUser->id,
            'category' => 'Operasional',
            'amount' => 125000,
            'payment_method' => 'Cash',
            'note' => 'Biaya operasional harian toko',
            'expense_date' => now()->subDays(5)->toDateString(),
        ]);
    }

    Auth::login($demoUser);

    $request->session()->regenerate();

    return redirect('/dashboard')->with('success', 'Kamu sedang masuk sebagai akun demo read-only.');
})->middleware('guest')->name('demo.login');

Route::get('/register', function () {
    return view('auth.register');
})->middleware('guest')->name('register');

Route::post('/register', function (Request $request) {
    $data = $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'business_name' => ['nullable', 'string', 'max:255'],
        'business_type' => ['nullable', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'min:8', 'confirmed'],
    ], [
        'email.unique' => 'Akun sudah terdaftar',
        'email.required' => 'Email wajib diisi',
        'email.email' => 'Format email tidak valid',
        'password.required' => 'Password wajib diisi',
        'password.min' => 'Password minimal 8 karakter',
        'password.confirmed' => 'Konfirmasi password tidak sesuai',
        'name.required' => 'Nama owner wajib diisi',
    ]);

    $user = User::create([
        'name' => $data['name'],
        'business_name' => $data['business_name'] ?? null,
        'business_type' => $data['business_type'] ?? null,
        'email' => $data['email'],
        'password' => Hash::make($data['password']),
        'role' => 'owner',
        'status' => 'active',
        'plan_name' => 'Free',
        'subscription_status' => 'active',
        'subscription_started_at' => now(),
        'subscription_ends_at' => now()->addDays(14),
    ]);

    Auth::login($user);

    $request->session()->regenerate();

    return redirect('/dashboard');
})->middleware('guest');

/*
|--------------------------------------------------------------------------
| Password Reset Pages
|--------------------------------------------------------------------------
*/

Route::get('/forgot-password', function () {
    return view('auth.forgot-password');
})->name('password.request');

Route::post('/forgot-password', function (Request $request) {
    $request->validate([
        'email' => ['required', 'email'],
    ], [
        'email.required' => 'Email wajib diisi.',
        'email.email' => 'Format email tidak valid.',
    ]);

    $status = Password::sendResetLink(
        $request->only('email')
    );

    if ($status === Password::RESET_LINK_SENT) {
        return back()->with('status', 'Link reset password sudah dikirim ke email jika akun terdaftar.');
    }

    return back()->withErrors([
        'email' => 'Reset gagal. Status Laravel: ' . $status,
    ]);
})->name('password.email');

Route::get('/reset-password/{token}', function (string $token, Request $request) {
    return view('auth.reset-password', [
        'token' => $token,
        'email' => $request->query('email'),
    ]);
})->name('password.reset');

Route::post('/reset-password', function (Request $request) {
    $request->validate([
        'token' => ['required'],
        'email' => ['required', 'email'],
        'password' => ['required', 'min:8', 'confirmed'],
    ], [
        'email.required' => 'Email wajib diisi.',
        'email.email' => 'Format email tidak valid.',
        'password.required' => 'Password baru wajib diisi.',
        'password.min' => 'Password minimal 8 karakter.',
        'password.confirmed' => 'Konfirmasi password tidak sesuai.',
    ]);

    $status = Password::reset(
        $request->only('email', 'password', 'password_confirmation', 'token'),
        function ($user, string $password) {
            // Tolak password baru jika sama dengan password yang sedang tersimpan.
            // Exception validasi ini terjadi sebelum token reset dihapus oleh Laravel,
            // sehingga pengguna masih bisa mencoba password lain dengan link yang sama.
            if (Hash::check($password, $user->getAuthPassword())) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'password' => 'Password baru harus berbeda dari password lama. Silakan pilih password lain.',
                ]);
            }

            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        }
    );

    return $status === Password::PASSWORD_RESET
        ? redirect('/login')->with('status', 'Password berhasil diubah. Silakan login dengan password baru.')
        : back()->withErrors(['email' => 'Token reset tidak valid atau sudah kedaluwarsa.']);
})->name('password.update');

Route::post('/logout', function (Request $request) {
    Auth::logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/');
})->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Protected Dashboard Pages
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'owner', 'demo.readonly'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/biodata', [BiodataController::class, 'index'])->name('biodata.index');
    Route::put('/biodata/profile', [BiodataController::class, 'updateProfile'])->name('biodata.profile.update');
    Route::put('/biodata/password', [BiodataController::class, 'updatePassword'])->name('biodata.password.update');

    Route::get('/sales/data', [SaleController::class, 'data'])->name('sales.data');
    Route::get('/sales/export', [SaleController::class, 'export'])->name('sales.export');
    Route::resource('sales', SaleController::class)->except(['create', 'show', 'edit']);

    Route::get('/products/data', [ProductController::class, 'data'])->name('products.data');
    Route::resource('products', ProductController::class)->except(['create', 'show', 'edit']);

    Route::resource('expenses', ExpenseController::class)->except(['create', 'show', 'edit']);

    Route::resource('customers', CustomerController::class)->except(['create', 'show', 'edit']);

    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::post('/reports/ai-insight', [ReportController::class, 'generateAiInsight'])->name('reports.ai-insight');

    Route::view('/help', 'help')->name('help');

    /**
     * UPDATED: Alur Support Tiket Sisi Owner (Menangani Riwayat & Detail Balasan)
     */
    Route::get('/help/support', [OwnerSupportController::class, 'index'])->name('owner.support.index');
    Route::get('/help/support/create', [OwnerSupportController::class, 'create'])->name('owner.support.create');
    Route::post('/help/support', [OwnerSupportController::class, 'store'])->name('owner.support.store');
    Route::get('/help/support/{id}', [OwnerSupportController::class, 'show'])->name('owner.support.show');

    // GLOBAL CHANNEL DIRECTORY

    Route::get(
        '/channels/search',
        [ChannelController::class, 'search']
    )->middleware('throttle:120,1')
    ->name('channels.search');

    Route::post(
        '/channels/select',
        [ChannelController::class, 'select']
    )->middleware('throttle:20,1')
    ->name('channels.select');

    Route::post(
        '/channels/custom',
        [ChannelController::class, 'storeCustom']
    )->middleware('throttle:20,1')
    ->name('channels.custom.store');
    });

/*
|--------------------------------------------------------------------------
| Superadmin Pages
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'superadmin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/users/data', [AdminUserController::class, 'usersData'])->name('users.data');
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');

    Route::patch('/users/{user}/suspend', [AdminUserController::class, 'suspend'])->name('users.suspend');
    Route::patch('/users/{user}/activate', [AdminUserController::class, 'activate'])->name('users.activate');

    Route::patch('/users/{user}/subscription', [AdminUserController::class, 'updateSubscription'])->name('users.subscription.update');
    Route::patch('/users/{user}/subscription/extend', [AdminUserController::class, 'extendSubscription'])->name('users.subscription.extend');

    Route::get('/subscriptions/data', [AdminUserController::class, 'subscriptionsData'])->name('subscriptions.data');
    Route::get('/subscriptions', [AdminUserController::class, 'subscriptions'])->name('subscriptions.index');

    Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

    /**
     * UPDATED: Manajemen Kendala Sisi Superadmin
     */
    Route::get('/support', [SuperadminSupportController::class, 'index'])->name('support.index');
    Route::get('/support/{id}', [SuperadminSupportController::class, 'show'])->name('support.show');
    Route::post('/support/{id}/reply', [SuperadminSupportController::class, 'reply'])->name('support.reply');

    Route::view('/plans', 'admin.plans.index')->name('plans.index');
});