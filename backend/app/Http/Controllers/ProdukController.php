<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProdukController extends Controller
{
    /**
     * Helper untuk mendapatkan identitas pemanggil tanpa membocorkan data pribadi.
     */
    private function resolveActor(Request $request): string
    {
        return $request->user() ? ('user_id:' . $request->user()->id) : ('ip:' . $request->ip());
    }

    /**
     * Normalisasi kode SKU: trim spasi dan ubah ke huruf kapital (null jika kosong).
     */
    private function normalizeSku(mixed $sku): ?string
    {
        if ($sku === null) {
            return null;
        }
        $trimmed = trim((string) $sku);

        return $trimmed === '' ? null : strtoupper($trimmed);
    }

    /**
     * Daftar produk promo aktif (diskon_persen > 0 dan stok > 0), urut diskon terbesar.
     */
    public function promo(Request $request)
    {
        $produks = Produk::where('diskon_persen', '>', 0)
            ->where('stok', '>', 0)
            ->orderByDesc('diskon_persen')
            ->get();

        return response()->json([
            'status'  => 'success',
            'message' => 'Daftar produk promo aktif berhasil diambil',
            'data'    => $produks,
        ], 200);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $produks = Produk::all();

            return response()->json([
                'status'  => 'success',
                'message' => 'Daftar produk berhasil diambil',
                'data'    => $produks,
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Gagal mengambil daftar produk dari basis data', [
                'actor'      => $this->resolveActor($request),
                'action'     => 'index_produk',
                'error_type' => get_class($e),
                'reason'     => 'Koneksi ke server basis data gagal: ' . $e->getMessage(),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghubungi basis data',
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $actor = $this->resolveActor($request);

        $input = $request->all();
        if (array_key_exists('sku', $input)) {
            $input['sku'] = $this->normalizeSku($input['sku']);
        }
        if (!array_key_exists('diskon_persen', $input) || $input['diskon_persen'] === null || $input['diskon_persen'] === '') {
            $input['diskon_persen'] = 0;
        }

        // 1. Validasi Input
        $validator = Validator::make($input, [
            'sku'           => ['nullable', 'string', 'max:32', Rule::unique('produks', 'sku')],
            'nama'          => 'required|string|max:255',
            'kategori'      => 'required|string|max:100',
            'harga'         => 'required|numeric|min:0',
            'stok'          => 'required|integer|min:0',
            'diskon_persen' => 'integer|min:0|max:80',
            'deskripsi'     => 'nullable|string',
        ], [
            'sku.unique'        => 'Kode SKU sudah terdaftar pada produk lain.',
            'diskon_persen.max' => 'Diskon promo maksimal adalah 80%.',
            'diskon_persen.min' => 'Diskon promo tidak boleh bernilai negatif.',
        ]);

        $validator->after(function ($v) use ($input) {
            if (is_numeric($input['stok'] ?? null) && (int) $input['stok'] === 0 && is_numeric($input['diskon_persen'] ?? null) && (int) $input['diskon_persen'] > 0) {
                $v->errors()->add('diskon_persen', 'Produk dengan stok 0 tidak boleh diberi diskon promo.');
            }
        });

        // LOG 2 (WARNING): Validasi Gagal
        if ($validator->fails()) {
            Log::warning('Validasi penambahan produk gagal', [
                'actor'          => $actor,
                'action'         => 'store_produk',
                'invalid_fields' => array_keys($validator->errors()->toArray()),
                'reason'         => 'Input dari klien tidak memenuhi aturan validasi yang ditetapkan',
            ]);

            return response()->json([
                'message' => 'The given data was invalid.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // 2. Simpan ke Basis Data
        try {
            $produk = Produk::create($validator->validated());

            // LOG 1 (INFO): Berhasil Menyimpan Data
            Log::info('Produk baru berhasil disimpan ke basis data', [
                'actor'       => $actor,
                'action'      => 'store_produk',
                'produk_id'   => $produk->id,
                'nama_produk' => $produk->nama,
                'kategori'    => $produk->kategori,
                'reason'      => 'Data produk baru berhasil divalidasi dan disimpan ke basis data',
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Produk berhasil dibuat',
                'data'    => $produk,
            ], 201);
        } catch (\Throwable $e) {
            // LOG 3 (ERROR): Gagal Menghubungi Basis Data
            Log::error('Gagal menghubungi basis data saat menyimpan produk', [
                'actor'      => $actor,
                'action'     => 'store_produk',
                'error_type' => get_class($e),
                'reason'     => 'Koneksi ke basis data terputus atau query SQL gagal dieksekusi: ' . $e->getMessage(),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghubungi basis data',
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Produk $produk)
    {
        return response()->json([
            'status'  => 'success',
            'message' => 'Detail produk berhasil diambil',
            'data'    => $produk,
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Produk $produk)
    {
        $actor = $this->resolveActor($request);

        $input = $request->all();
        if (array_key_exists('sku', $input)) {
            $input['sku'] = $this->normalizeSku($input['sku']);
        }

        $validator = Validator::make($input, [
            'sku'           => ['nullable', 'string', 'max:32', Rule::unique('produks', 'sku')->ignore($produk->id)],
            'nama'          => 'sometimes|required|string|max:255',
            'kategori'      => 'sometimes|required|string|max:100',
            'harga'         => 'sometimes|required|numeric|min:0',
            'stok'          => 'sometimes|required|integer|min:0',
            'diskon_persen' => 'sometimes|integer|min:0|max:80',
            'deskripsi'     => 'nullable|string',
        ], [
            'sku.unique'        => 'Kode SKU sudah terdaftar pada produk lain.',
            'diskon_persen.max' => 'Diskon promo maksimal adalah 80%.',
            'diskon_persen.min' => 'Diskon promo tidak boleh bernilai negatif.',
        ]);

        $validator->after(function ($v) use ($input, $produk) {
            $effectiveStok = array_key_exists('stok', $input) && is_numeric($input['stok'])
                ? (int) $input['stok']
                : (int) $produk->stok;
            $effectiveDiskon = array_key_exists('diskon_persen', $input) && is_numeric($input['diskon_persen'])
                ? (int) $input['diskon_persen']
                : (int) ($produk->diskon_persen ?? 0);

            if ($effectiveStok === 0 && $effectiveDiskon > 0) {
                $v->errors()->add('diskon_persen', 'Produk dengan stok 0 tidak boleh diberi diskon promo.');
            }
        });

        if ($validator->fails()) {
            Log::warning('Validasi pembaruan produk gagal', [
                'actor'          => $actor,
                'action'         => 'update_produk',
                'produk_id'      => $produk->id,
                'invalid_fields' => array_keys($validator->errors()->toArray()),
                'reason'         => 'Input pembaruan tidak valid',
            ]);

            return response()->json([
                'message' => 'The given data was invalid.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $produk->update($validator->validated());

            Log::info('Produk berhasil diperbarui di basis data', [
                'actor'       => $actor,
                'action'      => 'update_produk',
                'produk_id'   => $produk->id,
                'nama_produk' => $produk->nama,
                'reason'      => 'Perubahan data produk berhasil disimpan ke basis data',
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Produk berhasil diperbarui',
                'data'    => $produk->fresh(),
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Gagal memperbarui produk pada basis data', [
                'actor'      => $actor,
                'action'     => 'update_produk',
                'produk_id'  => $produk->id,
                'error_type' => get_class($e),
                'reason'     => 'Koneksi basis data gagal: ' . $e->getMessage(),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghubungi basis data',
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Produk $produk)
    {
        $actor = $this->resolveActor($request);

        try {
            $produkId = $produk->id;
            $namaProduk = $produk->nama;
            $produk->delete();

            Log::info('Produk berhasil dihapus dari basis data', [
                'actor'       => $actor,
                'action'      => 'destroy_produk',
                'produk_id'   => $produkId,
                'nama_produk' => $namaProduk,
                'reason'      => 'Baris data produk berhasil dihapus dari basis data',
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Produk berhasil dihapus',
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus produk dari basis data', [
                'actor'      => $actor,
                'action'     => 'destroy_produk',
                'produk_id'  => $produk->id,
                'error_type' => get_class($e),
                'reason'     => 'Koneksi basis data gagal: ' . $e->getMessage(),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghubungi basis data',
            ], 500);
        }
    }
}
