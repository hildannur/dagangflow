
@extends('layouts.dashboard', [
    'title' => 'Bantuan - DagangFlow',
    'pageTitle' => 'Bantuan',
    'subtitle' => 'Panduan cepat, pertanyaan umum, dan bantuan penggunaan DagangFlow'
])

@php
    $user = auth()->user();

    $whatsappNumber = '6282336722751';

    $whatsappMessage = rawurlencode(
        "Halo tim DagangFlow, saya membutuhkan bantuan.\n\n"
        . "Nama akun: " . ($user->name ?? 'Pengguna Demo') . "\n"
        . "Nama bisnis: " . ($user->business_name ?? '-') . "\n"
        . "Paket: " . ($user->plan_name ?? 'Free') . "\n\n"
        . "Kendala atau pertanyaan:\n"
    );

    $whatsappUrl = "https://wa.me/{$whatsappNumber}?text={$whatsappMessage}";
@endphp

@section('actions')

    <a
        href="{{ $whatsappUrl }}"
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-[#25D366] text-white text-sm font-semibold hover:bg-[#20BA5A] transition"
    >
        <x-lucide-message-circle class="w-4 h-4" />
        Hubungi Admin
    </a>

@endsection

@section('content')

    <div class="space-y-8">

        {{-- Notification --}}

        @if(session('success'))

            <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-5 py-4 rounded-2xl text-sm font-semibold">

                {{ session('success') }}

            </div>

        @endif


        {{-- Help Center Banner --}}

        <div class="bg-[#0F172A] rounded-3xl p-6 md:p-8 text-white shadow-sm overflow-hidden relative">

            <div class="absolute -top-16 -right-16 w-56 h-56 rounded-full bg-emerald-400/20 blur-3xl pointer-events-none"></div>

            <div class="absolute -bottom-20 -left-20 w-64 h-64 rounded-full bg-blue-400/10 blur-3xl pointer-events-none"></div>

            <div class="relative grid grid-cols-1 xl:grid-cols-12 gap-8 items-center">

                <div class="xl:col-span-8">

                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/10 text-emerald-300 text-sm font-semibold">

                        <x-lucide-life-buoy class="w-4 h-4" />

                        Pusat Bantuan DagangFlow

                    </div>

                    <h2 class="text-3xl md:text-4xl font-black mt-5 leading-tight tracking-tight">

                        Butuh panduan menggunakan DagangFlow?

                    </h2>

                    <p class="text-sm md:text-base text-slate-300 mt-4 leading-relaxed max-w-3xl">

                        Temukan panduan cepat untuk mengelola produk, mencatat penjualan, memantau pengeluaran, membaca laporan, dan menggunakan fitur AI Insight.

                    </p>

                </div>


                {{-- Status Paket --}}

                <div class="xl:col-span-4">

                    <div class="bg-white/10 border border-white/10 rounded-3xl p-5 backdrop-blur">

                        <p class="text-sm text-slate-300">

                            Status paket kamu

                        </p>

                        <div class="flex items-center justify-between gap-4 mt-3">

                            <div>

                                <h3 class="text-2xl font-black">

                                    {{ $user->plan_name ?: 'Free' }}

                                </h3>

                                <p class="text-xs text-slate-400 mt-1">

                                    {{ ucfirst($user->subscription_status ?: 'active') }}

                                </p>

                            </div>

                            <div class="w-12 h-12 rounded-2xl bg-emerald-500 text-white flex items-center justify-center">

                                <x-lucide-badge-check class="w-6 h-6" />

                            </div>

                        </div>

                        <div class="mt-4 pt-4 border-t border-white/10">

                            <p class="text-xs text-slate-300 leading-relaxed">

                                Layanan bantuan WhatsApp tersedia untuk semua pengguna DagangFlow tanpa batasan paket.

                            </p>

                            <a
                                href="{{ $whatsappUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="mt-4 w-full inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-[#25D366] text-white text-sm font-semibold hover:bg-[#20BA5A] transition"
                            >

                                <x-lucide-message-circle class="w-4 h-4" />

                                Hubungi Admin

                            </a>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        {{-- Panduan Fitur --}}

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5">


            {{-- Produk dan Stok --}}

            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">

                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">

                    <x-lucide-package class="w-6 h-6" />

                </div>

                <h3 class="text-lg font-black text-slate-900 mt-5">

                    Produk & Stok

                </h3>

                <p class="text-sm text-slate-500 mt-2 leading-relaxed">

                    Tambahkan produk, atur harga jual, modal, stok, dan batas stok rendah.

                </p>

            </div>


            {{-- Penjualan --}}

            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">

                <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center">

                    <x-lucide-receipt-text class="w-6 h-6" />

                </div>

                <h3 class="text-lg font-black text-slate-900 mt-5">

                    Penjualan

                </h3>

                <p class="text-sm text-slate-500 mt-2 leading-relaxed">

                    Catat transaksi dari offline, WhatsApp, marketplace, atau food delivery.

                </p>

            </div>


            {{-- Pengeluaran --}}

            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">

                <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center">

                    <x-lucide-wallet class="w-6 h-6" />

                </div>

                <h3 class="text-lg font-black text-slate-900 mt-5">

                    Pengeluaran

                </h3>

                <p class="text-sm text-slate-500 mt-2 leading-relaxed">

                    Catat biaya operasional agar estimasi laba bisnis lebih realistis.

                </p>

            </div>


            {{-- Laporan --}}

            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">

                <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center">

                    <x-lucide-chart-column-big class="w-6 h-6" />

                </div>

                <h3 class="text-lg font-black text-slate-900 mt-5">

                    Laporan

                </h3>

                <p class="text-sm text-slate-500 mt-2 leading-relaxed">

                    Pantau omzet, HPP, pengeluaran, margin, channel, dan produk terlaris.

                </p>

            </div>

        </div>


        {{-- FAQ dan Panduan Penggunaan --}}

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">


            {{-- Frequently Asked Questions --}}

            <div class="xl:col-span-2 bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">

                <div class="flex items-start justify-between gap-4 mb-6">

                    <div>

                        <h3 class="text-xl font-black text-slate-900">

                            Pertanyaan Umum

                        </h3>

                        <p class="text-sm text-slate-500 mt-1">

                            Beberapa pertanyaan yang sering muncul saat memakai DagangFlow.

                        </p>

                    </div>

                    <div class="w-11 h-11 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">

                        <x-lucide-circle-help class="w-5 h-5" />

                    </div>

                </div>

                <div class="space-y-4">


                    {{-- FAQ 1 --}}

                    <div class="rounded-2xl border border-slate-200 p-5">

                        <h4 class="font-black text-slate-900">

                            Kenapa stok produk berkurang otomatis?

                        </h4>

                        <p class="text-sm text-slate-500 mt-2 leading-relaxed">

                            Setiap penjualan yang dicatat akan mengurangi stok produk sesuai jumlah terjual. Jika transaksi dihapus, stok akan dikembalikan.

                        </p>

                    </div>


                    {{-- FAQ 2 --}}

                    <div class="rounded-2xl border border-slate-200 p-5">

                        <h4 class="font-black text-slate-900">

                            Apa bedanya omzet, HPP, dan laba?

                        </h4>

                        <p class="text-sm text-slate-500 mt-2 leading-relaxed">

                            Omzet adalah total penjualan kotor. HPP adalah modal produk yang terjual. Laba dihitung dari omzet dikurangi HPP, biaya platform, dan pengeluaran.

                        </p>

                    </div>


                    {{-- FAQ 3 --}}

                    <div class="rounded-2xl border border-slate-200 p-5">

                        <h4 class="font-black text-slate-900">

                            Kenapa laporan belum muncul?

                        </h4>

                        <p class="text-sm text-slate-500 mt-2 leading-relaxed">

                            Laporan membutuhkan data produk, penjualan, dan pengeluaran. Jika belum ada transaksi, beberapa bagian laporan akan terlihat kosong.

                        </p>

                    </div>


                    {{-- FAQ 4 --}}

                    <div class="rounded-2xl border border-slate-200 p-5">

                        <h4 class="font-black text-slate-900">

                            Apa fungsi AI Insight?

                        </h4>

                        <p class="text-sm text-slate-500 mt-2 leading-relaxed">

                            AI Insight membantu membaca performa bisnis berdasarkan data laporan dan memberi ringkasan serta rekomendasi aksi yang lebih mudah dipahami.

                        </p>

                    </div>


                    {{-- FAQ 5 --}}

                    <div class="rounded-2xl border border-slate-200 p-5">

                        <h4 class="font-black text-slate-900">

                            Bagaimana cara menghubungi admin DagangFlow?

                        </h4>

                        <p class="text-sm text-slate-500 mt-2 leading-relaxed">

                            Kamu dapat menghubungi admin secara langsung melalui WhatsApp. Layanan bantuan tersedia untuk semua pengguna, baik paket Free, Trial, Bulanan, maupun Tahunan.

                        </p>

                    </div>

                </div>

            </div>


            {{-- Right Panel --}}

            <div class="space-y-6">


                {{-- Alur Penggunaan --}}

                <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">

                    <h3 class="text-lg font-black text-slate-900">

                        Alur penggunaan yang disarankan

                    </h3>

                    <div class="space-y-5 mt-5">


                        {{-- Step 1 --}}

                        <div class="flex items-start gap-3">

                            <div class="w-8 h-8 rounded-full bg-emerald-500 text-white flex items-center justify-center shrink-0 text-sm font-black">

                                1

                            </div>

                            <div>

                                <p class="font-bold text-slate-900">

                                    Tambahkan produk

                                </p>

                                <p class="text-sm text-slate-500 mt-1">

                                    Isi harga jual, modal, dan stok awal.

                                </p>

                            </div>

                        </div>


                        {{-- Step 2 --}}

                        <div class="flex items-start gap-3">

                            <div class="w-8 h-8 rounded-full bg-emerald-500 text-white flex items-center justify-center shrink-0 text-sm font-black">

                                2

                            </div>

                            <div>

                                <p class="font-bold text-slate-900">

                                    Catat penjualan

                                </p>

                                <p class="text-sm text-slate-500 mt-1">

                                    Pilih produk, channel, jumlah terjual, dan biaya platform.

                                </p>

                            </div>

                        </div>


                        {{-- Step 3 --}}

                        <div class="flex items-start gap-3">

                            <div class="w-8 h-8 rounded-full bg-emerald-500 text-white flex items-center justify-center shrink-0 text-sm font-black">

                                3

                            </div>

                            <div>

                                <p class="font-bold text-slate-900">

                                    Catat pengeluaran

                                </p>

                                <p class="text-sm text-slate-500 mt-1">

                                    Masukkan biaya operasional agar laba lebih akurat.

                                </p>

                            </div>

                        </div>


                        {{-- Step 4 --}}

                        <div class="flex items-start gap-3">

                            <div class="w-8 h-8 rounded-full bg-emerald-500 text-white flex items-center justify-center shrink-0 text-sm font-black">

                                4

                            </div>

                            <div>

                                <p class="font-bold text-slate-900">

                                    Pantau laporan

                                </p>

                                <p class="text-sm text-slate-500 mt-1">

                                    Lihat omzet, laba, margin, channel, dan produk terlaris.

                                </p>

                            </div>

                        </div>

                    </div>

                </div>


                {{-- Tips --}}

                <div class="bg-emerald-50 rounded-3xl p-6 border border-emerald-100">

                    <div class="w-12 h-12 rounded-2xl bg-emerald-500 text-white flex items-center justify-center">

                        <x-lucide-lightbulb class="w-6 h-6" />

                    </div>

                    <h3 class="text-lg font-black text-slate-900 mt-5">

                        Tips

                    </h3>

                    <p class="text-sm text-slate-600 mt-2 leading-relaxed">

                        Catat transaksi setiap hari agar laporan DagangFlow lebih akurat dan mudah dipakai untuk mengambil keputusan bisnis.

                    </p>

                </div>

            </div>

        </div>


        {{-- Contact Support --}}

        <div class="bg-white rounded-3xl border border-slate-200 p-6 md:p-8 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">

            <div class="space-y-2 max-w-xl">

                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold w-fit">

                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>

                    Masih butuh bantuan?

                </span>

                <h3 class="text-xl font-black text-slate-900">

                    Tim DagangFlow siap membantu

                </h3>

                <p class="text-sm text-slate-500 leading-relaxed">

                    Mengalami kendala atau memiliki pertanyaan seputar DagangFlow? Hubungi admin kami secara langsung melalui WhatsApp.

                </p>

                <p class="text-xs text-slate-500 leading-relaxed">

                    Layanan bantuan tersedia untuk seluruh pengguna tanpa perlu berlangganan paket Premium.

                </p>

            </div>

            <div class="flex flex-col items-stretch gap-3 w-full lg:w-auto shrink-0">

                <a
                    href="{{ $whatsappUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-[#25D366] text-sm font-bold text-white hover:bg-[#20BA5A] transition shadow-sm whitespace-nowrap"
                >

                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        class="w-5 h-5 fill-current shrink-0"
                        viewBox="0 0 24 24"
                        aria-hidden="true"
                    >

                        <path d="M12.04 2a9.84 9.84 0 0 0-8.5 14.82L2 22l5.33-1.4A9.84 9.84 0 1 0 12.04 2zm0 1.8a8.04 8.04 0 1 1-4.1 14.95l-.35-.2-3.17.83.85-3.09-.22-.36A8.04 8.04 0 0 1 12.04 3.8zm-3.46 4.2c-.2 0-.52.08-.79.38-.27.3-1.03 1.01-1.03 2.46s1.06 2.85 1.21 3.05c.15.2 2.08 3.19 5.04 4.34.7.28 1.25.45 1.68.57.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.3.17-1.42-.07-.13-.27-.2-.57-.35-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.48-1.76-1.66-2.06-.17-.3-.02-.46.13-.61.14-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.48-.5-.67-.51z"/>

                    </svg>

                    Hubungi via WhatsApp

                </a>

                <p class="text-xs text-slate-500 text-center">

                    +62 823-3672-2751

                </p>

            </div>

        </div>

    </div>

@endsection
