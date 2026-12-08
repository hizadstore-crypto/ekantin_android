<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\Santri;
use App\Models\Product;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Search Santri (untuk autocomplete di form transaksi)
Route::get('/santri/search', function (Request $request) {
    $query = $request->input('q');
    $hasDebt = $request->input('has_debt'); // Filter santri berhutang
    $hasBalance = $request->input('has_balance'); // Filter santri punya saldo

    $santris = Santri::where('is_active', true)
        ->where(function ($q) use ($query) {
            $q->where('nama', 'like', "%{$query}%")
              ->orWhere('nomor_induk', 'like', "%{$query}%");
        });

    if ($hasDebt) {
        $santris->where('saldo', '<', 0);
    }

    if ($hasBalance) {
        $santris->where('saldo', '>', 0);
    }

    $santris = $santris->limit(10)->get(['id', 'nomor_induk', 'nama', 'kelas_kamar', 'saldo', 'batas_hutang', 'status_persetujuan']);

    return response()->json($santris);
})->middleware('web', 'auth');

// Search Products (untuk POS)
Route::get('/products/search', function (Request $request) {
    $query = $request->input('q');

    $products = Product::where('status', 'tersedia')
        ->where('stok', '>', 0)
        ->where(function ($q) use ($query) {
            $q->where('nama_produk', 'like', "%{$query}%")
              ->orWhere('kode_produk', 'like', "%{$query}%");
        })
        ->limit(20)
        ->get(['id', 'kode_produk', 'nama_produk', 'harga', 'stok', 'kategori']);

    return response()->json($products);
})->middleware('web', 'auth');

