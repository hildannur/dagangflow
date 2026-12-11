
<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\SuperadminSupportController;

use App\Http\Controllers\BiodataController;
use App\Http\Controllers\ChannelController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\OwnerSupportController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;

use App\Models\User;
use App\Services\DemoSandbox;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/*
|--------------------------------------------------------------------------
| Landing Page
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Login
|--------------------------------------------------------------------------
*/

Route::get('/login', function () {
    return view('auth.login');
})
    ->middleware('guest')
    ->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (DemoSandbox::isDemoEmail($credentials['email'])) {
        return back()->withErrors([
            'email' => 'Silakan gunakan tombol Coba Demo.',
        ])->onlyInput('email');
    }

    if (
        Auth::attempt(
            $credentials,
            $request->boolean('remember')
        )
    ) {
        $request->session()->regenerate();

        $request->session()->forget('demo_sandbox');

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

/*
|--------------------------------------------------------------------------
| Demo Login - Isolated Sandbox
|--------------------------------------------------------------------------
*/

Route::post('/demo-login', function (Request $request) {
    if (! extension_loaded('pdo_sqlite')) {
        return back()->withErrors([
            'demo' => 'Mode demo belum tersedia. Hubungi administrator.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Akun autentikasi demo
    |--------------------------------------------------------------------------
    |
    | Akun ini hanya digunakan sebagai identitas login.
    | Produk dan transaksi tidak dibuat di database utama.
    |
    */

    $demoUser = User::firstOrCreate(
        [
            'email' => DemoSandbox::EMAIL,
        ],
        [
            'name' => 'Demo Owner',
            'business_name' => 'Kopi Demo Nusantara',
            'business_type' => 'Food & Beverage',
            'password' => Hash::make(Str::random(48)),
            'role' => 'owner',
            'status' => 'active',
            'plan_name' => 'Free',
            'subscription_status' => 'active',
        ]
    );

    if (
        $demoUser->role !== 'owner'
        || $demoUser->status !== 'active'
    ) {
        return back()->withErrors([
            'demo' => 'Akun simulasi sedang tidak tersedia.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Buat sesi demo baru
    |--------------------------------------------------------------------------
    */

    Auth::login($demoUser, false);

    $request->session()->regenerate();

    app(DemoSandbox::class)->start($request);

    return redirect('/dashboard')->with(
        'success',
        'Selamat datang di mode demo DagangFlow. '
        . 'Seluruh perubahan hanya berlaku dalam sesi simulasi ini.'
    );

})
    ->middleware([
        'guest',
        'throttle:5,1',
    ])
    ->name('demo.login');

/*
|--------------------------------------------------------------------------
| Register
|--------------------------------------------------------------------------
*/

Route::get('/register', function () {
    return view('auth.register');
})
    ->middleware('guest')
    ->name('register');

Route::post('/register', function (Request $request) {
    $data = $request->validate([
        'name' => ['required', 'string', 'max:255'],

        'business_name' => [
            'nullable',
            'string',
            'max:255',
        ],

        'business_type' => [
            'nullable',
            'string',
            'max:255',
        ],

        'email' => [
            'required',
            'email',
            'max:255',
            'unique:users,email',
        ],

        'password' => [
            'required',
            'min:8',
            'confirmed',
        ],
    ], [
        'email.unique' => 'Akun sudah terdaftar',
        'email.required' => 'Email wajib diisi',
        'email.email' => 'Format email tidak valid',
        'password.required' => 'Password wajib diisi',
        'password.min' => 'Password minimal 8 karakter',
        'password.confirmed' => 'Konfirmasi password tidak sesuai',
        'name.required' => 'Nama owner wajib diisi',
    ]);

    if (DemoSandbox::isDemoEmail($data['email'])) {
        throw ValidationException::withMessages([
            'email' => 'Email ini dikhususkan untuk mode demo.',
        ]);
    }

    $user = User::create([
        'name' => $data['name'],

        'business_name' =>
            $data['business_name'] ?? null,

        'business_type' =>
            $data['business_type'] ?? null,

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

    $request->session()->forget('demo_sandbox');

    return redirect('/dashboard');

})->middleware('guest');

/*
|--------------------------------------------------------------------------
| Forgot Password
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

    if (DemoSandbox::isDemoEmail($request->email)) {
        return back()->withErrors([
            'email' => 'Password akun demo tidak dapat diubah.',
        ]);
    }

    $status = Password::sendResetLink(
        $request->only('email')
    );

    if ($status === Password::RESET_LINK_SENT) {
        return back()->with(
            'status',
            'Link reset password sudah dikirim ke email jika akun terdaftar.'
        );
    }

    return back()->withErrors([
        'email' => 'Reset gagal. Status Laravel: ' . $status,
    ]);

})->name('password.email');

/*
|--------------------------------------------------------------------------
| Reset Password
|--------------------------------------------------------------------------
*/

Route::get('/reset-password/{token}', function (
    string $token,
    Request $request
) {
    return view('auth.reset-password', [
        'token' => $token,
        'email' => $request->query('email'),
    ]);

})->name('password.reset');

Route::post('/reset-password', function (Request $request) {
    $request->validate([
        'token' => ['required'],

        'email' => [
            'required',
            'email',
        ],

        'password' => [
            'required',
            'min:8',
            'confirmed',
        ],
    ], [
        'email.required' => 'Email wajib diisi.',
        'email.email' => 'Format email tidak valid.',
        'password.required' => 'Password baru wajib diisi.',
        'password.min' => 'Password minimal 8 karakter.',
        'password.confirmed' => 'Konfirmasi password tidak sesuai.',
    ]);

    if (DemoSandbox::isDemoEmail($request->email)) {
        return back()->withErrors([
            'email' => 'Password akun demo tidak dapat diubah.',
        ]);
    }

    $status = Password::reset(
        $request->only(
            'email',
            'password',
            'password_confirmation',
            'token'
        ),

        function ($user, string $password) {

            if (
                Hash::check(
                    $password,
                    $user->getAuthPassword()
                )
            ) {
                throw ValidationException::withMessages([
                    'password' =>
                        'Password baru harus berbeda dari password lama. '
                        . 'Silakan pilih password lain.',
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

        ? redirect('/login')->with(
            'status',
            'Password berhasil diubah. Silakan login dengan password baru.'
        )

        : back()->withErrors([
            'email' => 'Token reset tidak valid atau sudah kedaluwarsa.',
        ]);

})->name('password.update');

/*
|--------------------------------------------------------------------------
| Logout
|--------------------------------------------------------------------------
*/

Route::post('/logout', function (Request $request) {
    Auth::logout();

    $request->session()->invalidate();

    $request->session()->regenerateToken();

    return redirect('/');

})
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Owner Dashboard
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'owner',
    'demo.readonly',
])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/dashboard',
        [DashboardController::class, 'index']
    )->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Biodata
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/biodata',
        [BiodataController::class, 'index']
    )->name('biodata.index');

    Route::put(
        '/biodata/profile',
        [BiodataController::class, 'updateProfile']
    )->name('biodata.profile.update');

    Route::put(
        '/biodata/password',
        [BiodataController::class, 'updatePassword']
    )->name('biodata.password.update');

    /*
    |--------------------------------------------------------------------------
    | Sales
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/sales/data',
        [SaleController::class, 'data']
    )->name('sales.data');

    Route::get(
        '/sales/export',
        [SaleController::class, 'export']
    )->name('sales.export');

    Route::resource(
        'sales',
        SaleController::class
    )->except([
        'create',
        'show',
        'edit',
    ]);

    /*
    |--------------------------------------------------------------------------
    | Products & Stock
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/products/data',
        [ProductController::class, 'data']
    )->name('products.data');

    Route::resource(
        'products',
        ProductController::class
    )->except([
        'create',
        'show',
        'edit',
    ]);

    /*
    |--------------------------------------------------------------------------
    | Expenses
    |--------------------------------------------------------------------------
    */

    Route::resource(
        'expenses',
        ExpenseController::class
    )->except([
        'create',
        'show',
        'edit',
    ]);

    /*
    |--------------------------------------------------------------------------
    | Reports
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/reports/export',
        [ReportController::class, 'export']
    )->name('reports.export');

    Route::get(
        '/reports',
        [ReportController::class, 'index']
    )->name('reports.index');

    Route::post(
        '/reports/ai-insight',
        [ReportController::class, 'generateAiInsight']
    )->name('reports.ai-insight');

    /*
    |--------------------------------------------------------------------------
    | Help Center
    |--------------------------------------------------------------------------
    */

    Route::view(
        '/help',
        'help'
    )->name('help');

    Route::get(
        '/help/support',
        [OwnerSupportController::class, 'index']
    )->name('owner.support.index');

    Route::get(
        '/help/support/create',
        [OwnerSupportController::class, 'create']
    )->name('owner.support.create');

    Route::post(
        '/help/support',
        [OwnerSupportController::class, 'store']
    )->name('owner.support.store');

    Route::get(
        '/help/support/{id}',
        [OwnerSupportController::class, 'show']
    )->name('owner.support.show');

    /*
    |--------------------------------------------------------------------------
    | Global Channel Directory
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/channels/search',
        [ChannelController::class, 'search']
    )
        ->middleware('throttle:120,1')
        ->name('channels.search');

    Route::post(
        '/channels/select',
        [ChannelController::class, 'select']
    )
        ->middleware('throttle:20,1')
        ->name('channels.select');

    Route::post(
        '/channels/custom',
        [ChannelController::class, 'storeCustom']
    )
        ->middleware('throttle:20,1')
        ->name('channels.custom.store');
});

/*
|--------------------------------------------------------------------------
| Superadmin Dashboard
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'superadmin',
])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get(
            '/dashboard',
            [AdminDashboardController::class, 'index']
        )->name('dashboard');

        /*
        |--------------------------------------------------------------------------
        | User Management
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/users/data',
            [AdminUserController::class, 'usersData']
        )->name('users.data');

        Route::get(
            '/users',
            [AdminUserController::class, 'index']
        )->name('users.index');

        Route::get(
            '/users/{user}',
            [AdminUserController::class, 'show']
        )->name('users.show');

        Route::patch(
            '/users/{user}/suspend',
            [AdminUserController::class, 'suspend']
        )->name('users.suspend');

        Route::patch(
            '/users/{user}/activate',
            [AdminUserController::class, 'activate']
        )->name('users.activate');

        Route::patch(
            '/users/{user}/subscription',
            [AdminUserController::class, 'updateSubscription']
        )->name('users.subscription.update');

        Route::patch(
            '/users/{user}/subscription/extend',
            [AdminUserController::class, 'extendSubscription']
        )->name('users.subscription.extend');

        Route::delete(
            '/users/{user}',
            [AdminUserController::class, 'destroy']
        )->name('users.destroy');

        /*
        |--------------------------------------------------------------------------
        | Subscription Management
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/subscriptions/data',
            [AdminUserController::class, 'subscriptionsData']
        )->name('subscriptions.data');

        Route::get(
            '/subscriptions',
            [AdminUserController::class, 'subscriptions']
        )->name('subscriptions.index');

        /*
        |--------------------------------------------------------------------------
        | Support Management
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/support',
            [SuperadminSupportController::class, 'index']
        )->name('support.index');

        Route::get(
            '/support/{id}',
            [SuperadminSupportController::class, 'show']
        )->name('support.show');

        Route::post(
            '/support/{id}/reply',
            [SuperadminSupportController::class, 'reply']
        )->name('support.reply');

        /*
        |--------------------------------------------------------------------------
        | Plans
        |--------------------------------------------------------------------------
        */

        Route::view(
            '/plans',
            'admin.plans.index'
        )->name('plans.index');
    });
