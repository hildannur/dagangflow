<?php

namespace App\Services;

use App\Models\User;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Expense;
use App\Models\Customer;
use Database\Seeders\ChannelCatalogSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class DemoSandbox
{
    public const EMAIL = 'demo@dagangflow.test';

    public const CONNECTION = 'demo_sandbox';

    public const LIFETIME_MINUTES = 120;

    /*
    |--------------------------------------------------------------------------
    | Identifikasi akun demo
    |--------------------------------------------------------------------------
    */

    public static function isDemoEmail(?string $email): bool
    {
        return strtolower(trim((string) $email)) === self::EMAIL;
    }

    /*
    |--------------------------------------------------------------------------
    | Lokasi penyimpanan database simulasi
    |--------------------------------------------------------------------------
    */

    public static function directory(): string
    {
        return storage_path('app/private/demo-sandboxes');
    }

    /*
    |--------------------------------------------------------------------------
    | Membuat sesi demo baru
    |--------------------------------------------------------------------------
    */

    public function start(Request $request): void
    {
        $request->session()->put('demo_sandbox', [
            'token' => (string) Str::uuid(),

            'expires_at' => now()
                ->addMinutes(self::LIFETIME_MINUTES)
                ->timestamp,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Validasi sesi demo
    |--------------------------------------------------------------------------
    */

    public function isValid(Request $request): bool
    {
        $token = $request->session()->get(
            'demo_sandbox.token'
        );

        $expiresAt = $request->session()->get(
            'demo_sandbox.expires_at'
        );

        return is_string($token)
            && Str::isUuid($token)
            && is_numeric($expiresAt)
            && (int) $expiresAt > now()->timestamp;
    }

    /*
    |--------------------------------------------------------------------------
    | Menjalankan aplikasi dalam database simulasi
    |--------------------------------------------------------------------------
    */

    public function run(
        Request $request,
        User $user,
        callable $callback
    ): mixed {

        if (! $this->isValid($request)) {
            abort(403, 'Sesi demo tidak valid atau sudah berakhir.');
        }

        if (! self::isDemoEmail($user->email)) {
            abort(403, 'Akun ini bukan akun demo.');
        }

        if (! extension_loaded('pdo_sqlite')) {
            abort(503, 'Mode demo membutuhkan PDO SQLite.');
        }

        $token = $request->session()->get(
            'demo_sandbox.token'
        );

        $directory = self::directory()
            . DIRECTORY_SEPARATOR
            . $token;

        File::ensureDirectoryExists(
            $directory,
            0700,
            true
        );

        $databasePath = $directory
            . DIRECTORY_SEPARATOR
            . 'demo.sqlite';

        $readyPath = $directory
            . DIRECTORY_SEPARATOR
            . '.ready';

        $lockPath = $directory
            . DIRECTORY_SEPARATOR
            . '.lock';

        $lock = fopen($lockPath, 'c+');

        if ($lock === false) {
            throw new RuntimeException(
                'Database simulasi tidak dapat dikunci.'
            );
        }

        $originalConnection = DB::getDefaultConnection();

        $originalConfig = config(
            'database.connections.' . self::CONNECTION
        );

        try {

            if (! flock($lock, LOCK_EX)) {
                throw new RuntimeException(
                    'Sesi simulasi tidak dapat dikunci.'
                );
            }

            if (! $this->isValid($request)) {
                abort(403, 'Sesi demo sudah berakhir.');
            }

            $needsInitialization =
                ! is_file($databasePath)
                || ! is_file($readyPath);

            /*
            |--------------------------------------------------------------------------
            | Buat database SQLite apabila belum tersedia
            |--------------------------------------------------------------------------
            */

            if ($needsInitialization) {

                File::delete([
                    $databasePath,
                    $readyPath,
                    $databasePath . '-wal',
                    $databasePath . '-shm',
                    $databasePath . '-journal',
                ]);

                if (! touch($databasePath)) {
                    throw new RuntimeException(
                        'Database simulasi gagal dibuat.'
                    );
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Konfigurasi koneksi SQLite
            |--------------------------------------------------------------------------
            */

            config([
                'database.connections.' . self::CONNECTION => [
                    'driver' => 'sqlite',
                    'url' => null,
                    'database' => $databasePath,
                    'prefix' => '',
                    'foreign_key_constraints' => true,
                    'busy_timeout' => 5000,
                    'journal_mode' => 'DELETE',
                    'synchronous' => null,
                    'transaction_mode' => 'DEFERRED',
                ],
            ]);

            DB::purge(self::CONNECTION);

            DB::setDefaultConnection(
                self::CONNECTION
            );

            Schema::clearResolvedInstance('db.schema');

            /*
            |--------------------------------------------------------------------------
            | Inisialisasi struktur dan data contoh
            |--------------------------------------------------------------------------
            */

            if ($needsInitialization) {

                $exitCode = Artisan::call('migrate', [
                    '--database' => self::CONNECTION,
                    '--force' => true,
                    '--no-interaction' => true,
                ]);

                if ($exitCode !== 0) {
                    throw new RuntimeException(
                        'Migration database simulasi gagal.'
                    );
                }

                DB::setDefaultConnection(
                    self::CONNECTION
                );

                Schema::clearResolvedInstance('db.schema');

                DB::connection(self::CONNECTION)
                    ->transaction(function () use ($user) {

                        $this->seedDefaultData(
                            $user->id
                        );

                    });

                if (! touch($readyPath)) {
                    throw new RuntimeException(
                        'Inisialisasi database demo gagal.'
                    );
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Pastikan koneksi tetap menggunakan database demo
            |--------------------------------------------------------------------------
            */

            if (
                DB::getDefaultConnection()
                !== self::CONNECTION
            ) {
                throw new RuntimeException(
                    'Koneksi database simulasi tidak valid.'
                );
            }

            return $callback();

        } finally {

            /*
            |--------------------------------------------------------------------------
            | Kembalikan koneksi ke database utama
            |--------------------------------------------------------------------------
            */

            DB::setDefaultConnection(
                $originalConnection
            );

            if (app()->resolved('migrator')) {

                app('migrator')->setConnection(
                    $originalConnection
                );
            }

            DB::purge(self::CONNECTION);

            config([
                'database.connections.' . self::CONNECTION
                    => $originalConfig,
            ]);

            Schema::clearResolvedInstance('db.schema');

            flock($lock, LOCK_UN);

            fclose($lock);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Data default DagangFlow
    |--------------------------------------------------------------------------
    */

    private function seedDefaultData(int $userId): void
    {
        // Perlindungan agar seeder tidak berjalan di MySQL utama.
        if (
            DB::getDefaultConnection()
            !== self::CONNECTION
        ) {
            throw new RuntimeException(
                'Data demo hanya boleh dibuat pada database simulasi.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Identitas akun simulasi
        |--------------------------------------------------------------------------
        */

        DB::connection(self::CONNECTION)
            ->table('users')
            ->insert([
                'id' => $userId,

                'name' => 'Demo Owner',

                'email' => self::EMAIL,

                'password' => Hash::make(
                    Str::random(48)
                ),

                'role' => 'owner',

                'status' => 'active',

                'business_name' => 'Kopi Demo Nusantara',

                'business_type' => 'Food & Beverage',

                'plan_name' => 'Free',

                'subscription_status' => 'active',

                'subscription_started_at' => now(),

                'subscription_ends_at' => now()
                    ->addDays(14),

                'created_at' => now(),

                'updated_at' => now(),
            ]);

        /*
        |--------------------------------------------------------------------------
        | Katalog channel
        |--------------------------------------------------------------------------
        */

        (new ChannelCatalogSeeder())->run();

        /*
        |--------------------------------------------------------------------------
        | Produk default
        |--------------------------------------------------------------------------
        */

        $products = [

            'kopi_susu' => [
                'name' => 'Kopi Susu Aren',
                'category' => 'Minuman',
                'selling_price' => 18000,
                'cost_price' => 9000,
                'stock' => 120,
                'low_stock_limit' => 10,
            ],

            'es_coklat' => [
                'name' => 'Es Coklat Premium',
                'category' => 'Minuman',
                'selling_price' => 16000,
                'cost_price' => 7500,
                'stock' => 85,
                'low_stock_limit' => 10,
            ],

            'roti_bakar' => [
                'name' => 'Roti Bakar Coklat Keju',
                'category' => 'Makanan',
                'selling_price' => 22000,
                'cost_price' => 11000,
                'stock' => 60,
                'low_stock_limit' => 8,
            ],

            'matcha' => [
                'name' => 'Matcha Latte',
                'category' => 'Minuman',
                'selling_price' => 25000,
                'cost_price' => 12000,
                'stock' => 75,
                'low_stock_limit' => 10,
            ],

            'americano' => [
                'name' => 'Iced Americano',
                'category' => 'Minuman',
                'selling_price' => 15000,
                'cost_price' => 6500,
                'stock' => 50,
                'low_stock_limit' => 10,
            ],

            'croissant' => [
                'name' => 'Butter Croissant',
                'category' => 'Makanan',
                'selling_price' => 23000,
                'cost_price' => 12000,
                'stock' => 9,
                'low_stock_limit' => 10,
            ],

            'kentang' => [
                'name' => 'French Fries',
                'category' => 'Makanan',
                'selling_price' => 17000,
                'cost_price' => 8000,
                'stock' => 35,
                'low_stock_limit' => 5,
            ],

            'thai_tea' => [
                'name' => 'Thai Tea Original',
                'category' => 'Minuman',
                'selling_price' => 14000,
                'cost_price' => 6000,
                'stock' => 0,
                'low_stock_limit' => 8,
            ],

        ];

        $createdProducts = [];

        foreach ($products as $key => $data) {

            $createdProducts[$key] = Product::create(
                array_merge(
                    ['user_id' => $userId],
                    $data
                )
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Penjualan default
        |--------------------------------------------------------------------------
        */

        $sales = [

            ['kopi_susu', 'Shopee', 8, 6000, 1],

            ['kopi_susu', 'GrabFood', 5, 7500, 2],

            ['es_coklat', 'TikTok Shop', 6, 5000, 3],

            ['roti_bakar', 'WhatsApp', 4, 0, 4],

            ['es_coklat', 'Offline', 7, 0, 5],

            ['kopi_susu', 'Website', 3, 0, 6],

            ['matcha', 'GoFood', 5, 12500, 0],

            ['americano', 'Offline', 4, 0, 0],

            ['kentang', 'ShopeeFood', 3, 6000, 2],

            ['matcha', 'GrabFood', 4, 10000, 4],

            ['roti_bakar', 'GoFood', 6, 12000, 5],

            ['americano', 'WhatsApp', 5, 0, 6],

        ];

        foreach ($sales as [
            $productKey,
            $channel,
            $quantity,
            $platformFee,
            $daysAgo
        ]) {

            $product = $createdProducts[$productKey];

            $grossTotal =
                $product->selling_price * $quantity;

            $netTotal =
                $grossTotal - $platformFee;

            Sale::create([

                'user_id' => $userId,

                'product_id' => $product->id,

                'user_channel_id' => null,

                'channel' => $channel,

                'quantity' => $quantity,

                'selling_price' => $product->selling_price,

                'gross_total' => $grossTotal,

                'platform_fee' => $platformFee,

                'net_total' => $netTotal,

                'status' => 'Selesai',

                'note' => 'Data contoh DagangFlow',

                'sale_date' => now()
                    ->subDays($daysAgo)
                    ->toDateString(),
            ]);

            $product->decrement(
                'stock',
                $quantity
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Pengeluaran default
        |--------------------------------------------------------------------------
        */

        $expenses = [

            [
                'Bahan Baku',
                350000,
                'Transfer',
                'Pembelian bahan kopi, susu, dan coklat',
                2,
            ],

            [
                'Packaging',
                150000,
                'Cash',
                'Pembelian cup, sedotan, dan kemasan',
                3,
            ],

            [
                'Iklan',
                200000,
                'E-Wallet',
                'Promosi marketplace',
                4,
            ],

            [
                'Operasional',
                125000,
                'Cash',
                'Biaya operasional harian',
                5,
            ],

        ];

        foreach ($expenses as [
            $category,
            $amount,
            $payment,
            $note,
            $daysAgo
        ]) {

            Expense::create([

                'user_id' => $userId,

                'category' => $category,

                'amount' => $amount,

                'payment_method' => $payment,

                'note' => $note,

                'expense_date' => now()
                    ->subDays($daysAgo)
                    ->toDateString(),
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Pelanggan default
        |--------------------------------------------------------------------------
        */

        $customers = [

            [
                'Pelanggan Demo A',
                'WhatsApp',
                5,
                150000,
                1,
            ],

            [
                'Pelanggan Demo B',
                'Shopee',
                3,
                126000,
                2,
            ],

            [
                'Pelanggan Demo C',
                'GrabFood',
                4,
                180000,
                3,
            ],

            [
                'Pelanggan Demo D',
                'Offline',
                2,
                58000,
                4,
            ],

            [
                'Pelanggan Demo E',
                'GoFood',
                6,
                240000,
                0,
            ],

        ];

        foreach ($customers as [
            $name,
            $channel,
            $totalOrders,
            $totalSpent,
            $daysAgo
        ]) {

            Customer::create([

                'user_id' => $userId,

                'name' => $name,

                'phone' => null,

                'channel' => $channel,

                'total_orders' => $totalOrders,

                'total_spent' => $totalSpent,

                'last_order_date' => now()
                    ->subDays($daysAgo)
                    ->toDateString(),

                'note' => 'Pelanggan fiktif untuk simulasi',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Membersihkan database simulasi kedaluwarsa
    |--------------------------------------------------------------------------
    */

    public function pruneExpired(): int
    {
        $root = self::directory();

        if (! is_dir($root)) {
            return 0;
        }

        $deleted = 0;

        $cutoff = now()
            ->subHours(3)
            ->timestamp;

        foreach (File::directories($root) as $directory) {

            if (! Str::isUuid(basename($directory))) {
                continue;
            }

            if (
                File::lastModified($directory)
                > $cutoff
            ) {
                continue;
            }

            $lockPath = $directory
                . DIRECTORY_SEPARATOR
                . '.lock';

            $lock = fopen($lockPath, 'c+');

            if ($lock === false) {
                continue;
            }

            if (! flock($lock, LOCK_EX | LOCK_NB)) {

                fclose($lock);

                continue;
            }

            try {

                $deletedSuccessfully = File::delete([

                    $directory . '/demo.sqlite',

                    $directory . '/demo.sqlite-wal',

                    $directory . '/demo.sqlite-shm',

                    $directory . '/demo.sqlite-journal',

                    $directory . '/.ready',

                ]);

            } finally {

                flock($lock, LOCK_UN);

                fclose($lock);
            }

            if ($deletedSuccessfully) {

                File::delete($lockPath);

                if (@rmdir($directory)) {
                    $deleted++;
                }
            }
        }

        return $deleted;
    }
}
