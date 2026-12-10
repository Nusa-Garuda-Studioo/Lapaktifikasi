<?php

namespace App\Http\Controllers;

use App\Models\CustomerModel;
use Illuminate\Http\Request;
use App\Models\ProdukModel;
use App\Models\TipeLayanan;
use App\Models\VarianLayanan;
use App\Models\StokAkun;
use App\Models\User;
use App\Models\BeliProdukModel;
use App\Models\ScreenshotsProdukModel;
use App\Models\Toko;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use ZipArchive;

class ProductDigitalController extends Controller
{
    protected $messages = [
        'nama_produk.required' => 'Nama tidak boleh kosong.',
        'deskripsi.required' => 'Deskripsi tidak boleh kosong.',
        'status.required' => 'Status tidak boleh kosong.',
        'harga.required' => 'Harga tidak boleh kosong.',
        'harga.numeric' => 'Inputan harga harus berupa angka.',
        'harga.max_digits' => 'Nominal harga tidak boleh lebih dari 10 digit.',
        'file.required' => 'File zip harus di upload.',
        'file.extensions' => 'File yang Anda upload tidak valid.',
        'file.mimetypes' => 'File yang Anda upload tidak valid.',
        'gambar.image' => 'Cover image harus berupa gambar.',
        'gambar.mimes' => 'Format cover image harus jpeg, png, jpg, atau webp.',
        'gambar.max' => 'Ukuran cover image maksimal 2MB.',
    ];

    protected function setSessionFlash($detectMessage, $message)
    {
        Session::flash($detectMessage, $message);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user_id = Auth::id();
        $role = User::find($user_id);

        if (!$role) {
            return redirect('/login');
        }

        if ($role->role_id == 1) {
            // Admin sees all digital products (read-only)
            $semuaProduk = ProdukModel::with('toko')->where('tipe_produk', 'digital')->get();
        } else if ($role->role_id == 3) {
            // Seller sees only their own digital products
            $toko = Toko::where('user_id', $user_id)->first();
            $semuaProduk = $toko ? ProdukModel::where('id_toko', $toko->id_toko)->where('tipe_produk', 'digital')->get() : collect();
        } else if ($role->role_id == 2) {
            // Customer: redirect to daftar toko
            return redirect('/daftar_toko');
        }

        return view('produk_digital.index', ($role->role_id == 1 || $role->role_id == 3 ? compact('semuaProduk') : []));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        if (Auth::user()->role_id != 3) {
            abort(403, 'Forbidden access. Only sellers can manage products.');
        }
        return view('produk_digital.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if (Auth::user()->role_id != 3) {
            abort(403, 'Forbidden access. Only sellers can manage products.');
        }

        $toko = Toko::where('user_id', Auth::id())->first();
        if (!$toko) {
            abort(403, 'Toko Anda tidak ditemukan.');
        }

        $rules = [
            'nama_produk' => 'required|max:100',
            'deskripsi'   => 'nullable',
            'status'      => 'required|in:aktif,nonaktif',
            'gambar'      => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ];

        $validator = Validator::make($request->all(), $rules, $this->messages);
        if ($validator->fails()) {
            return redirect('/menu_produk_digital/create')->withErrors($validator)->withInput();
        }

        $gambarName = null;
        if ($request->hasFile('gambar')) {
            $file = $request->file('gambar');
            $gambarName = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('assets/img/produk_premium'), $gambarName);
        }

        ProdukModel::create([
            'nama_produk' => $request->input('nama_produk'),
            'tipe_produk' => 'digital',
            'deskripsi'   => $request->input('deskripsi'),
            'gambar'      => $gambarName,
            'file'        => null,
            'harga'       => null,
            'status'      => $request->input('status'),
            'id_toko'     => $toko->id_toko,
        ]);

        $this->setSessionFlash('success', 'Produk berhasil ditambahkan.');
        return redirect('/menu_produk_digital');
    }

    /**
     * show() — tidak digunakan lagi (semua produk premium, tidak ada screenshots ZIP).
     * Route ini sudah dihapus dari resource route. Redirect saja jika diakses langsung.
     */
    public function show(string $id)
    {
        return redirect('/menu_produk_digital');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        if (Auth::user()->role_id != 3) {
            abort(403, 'Forbidden access. Only sellers can manage products.');
        }

        $toko = Toko::where('user_id', Auth::id())->first();
        $data = ProdukModel::findOrFail($id);

        if (!$toko || $data->id_toko != $toko->id_toko) {
            abort(403, 'Forbidden access. Anda bukan pemilik produk ini.');
        }

        return view('produk_digital.edit', compact('data'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        if (Auth::user()->role_id != 3) {
            abort(403, 'Forbidden access. Only sellers can manage products.');
        }

        $toko = Toko::where('user_id', Auth::id())->first();
        $updateProduct = ProdukModel::findOrFail($id);

        if (!$toko || $updateProduct->id_toko != $toko->id_toko) {
            abort(403, 'Anda bukan pemilik produk ini.');
        }

        $rules = [
            'nama_produk' => 'required|max:100',
            'deskripsi'   => 'nullable',
            'status'      => 'required|in:aktif,nonaktif',
            'gambar'      => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ];

        $validator = Validator::make($request->all(), $rules, $this->messages);
        if ($validator->fails()) {
            return redirect('/menu_produk_digital/' . $id . '/edit')->withErrors($validator)->withInput();
        }

        $updateProduct->nama_produk = $request->input('nama_produk');
        $updateProduct->tipe_produk = 'digital';
        $updateProduct->deskripsi   = $request->input('deskripsi');
        $updateProduct->status      = $request->input('status');

        $oldGambar = $updateProduct->gambar;
        $newGambarName = null;

        if ($request->hasFile('gambar')) {
            $file = $request->file('gambar');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $newGambarName = time() . '_' . \Illuminate\Support\Str::random(10) . '.' . $ext;
            $file->move(public_path('assets/img/produk_premium'), $newGambarName);
            $updateProduct->gambar = $newGambarName;
        }

        try {
            $updateProduct->save();
        } catch (\Throwable $e) {
            if ($newGambarName && file_exists(public_path('assets/img/produk_premium/' . $newGambarName))) {
                @unlink(public_path('assets/img/produk_premium/' . $newGambarName));
            }
            throw $e;
        }

        if ($newGambarName && $oldGambar && file_exists(public_path('assets/img/produk_premium/' . $oldGambar))) {
            @unlink(public_path('assets/img/produk_premium/' . $oldGambar));
        }

        $this->setSessionFlash('success', 'Produk berhasil diupdate.');
        return redirect('/menu_produk_digital');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        if (Auth::user()->role_id != 3 && Auth::user()->role_id != 1) {
            abort(403, 'Forbidden access. Only sellers or admins can manage products.');
        }

        $user_id = Auth::id();
        $role_id = Auth::user()->role_id;
        $produk = ProdukModel::findOrFail($id);

        if ($role_id == 3) {
            $toko = Toko::where('user_id', $user_id)->first();
            if (!$toko || $produk->id_toko != $toko->id_toko) {
                abort(403, 'Anda bukan pemilik produk ini.');
            }
        }

        try {
            $deletedFully = false;
            $filesToDelete = [];
            $gambarToDelete = null;

            \Illuminate\Support\Facades\DB::transaction(function () use ($produk, &$deletedFully, &$filesToDelete, &$gambarToDelete) {
                $lockedProduk = ProdukModel::where('id_produk', $produk->id_produk)->lockForUpdate()->first();
                if (!$lockedProduk) {
                    return;
                }
                $tipeIds = TipeLayanan::where('id_produk', $lockedProduk->id_produk)->lockForUpdate()->pluck('id_tipe');
                $varians = VarianLayanan::whereIn('id_tipe', $tipeIds)->lockForUpdate()->get();
                $varianIds = $varians->pluck('id_varian');
                $hasPurchases = \App\Models\Pembelian::whereIn('id_varian', $varianIds)->exists();

                if ($hasPurchases) {
                    VarianLayanan::whereIn('id_tipe', $tipeIds)->update(['status' => 'nonaktif']);
                    TipeLayanan::where('id_produk', $lockedProduk->id_produk)->update(['status' => 'nonaktif']);
                    $lockedProduk->update(['status' => 'nonaktif']);
                    return;
                }

                foreach ($varians as $v) {
                    if (!empty($v->file_path)) {
                        $filesToDelete[] = $v->file_path;
                    }
                }
                $gambarToDelete = $lockedProduk->gambar;

                VarianLayanan::whereIn('id_tipe', $tipeIds)->delete();
                TipeLayanan::where('id_produk', $lockedProduk->id_produk)->delete();
                $lockedProduk->delete();
                $deletedFully = true;
            });

            if ($deletedFully) {
                foreach ($filesToDelete as $fp) {
                    $priv = storage_path('app/private/file_digital/' . $fp);
                    $pub = public_path('assets/file_digital/' . $fp);
                    if (file_exists($priv)) @unlink($priv);
                    if (file_exists($pub)) @unlink($pub);
                }
                if ($gambarToDelete && file_exists(public_path('assets/img/produk_premium/' . $gambarToDelete))) {
                    @unlink(public_path('assets/img/produk_premium/' . $gambarToDelete));
                }
                $this->setSessionFlash('success', 'Produk digital berhasil dihapus.');
            } else {
                $this->setSessionFlash('success', 'Produk ini memiliki riwayat transaksi. Status produk diubah menjadi non-aktif agar data transaksi pembeli tetap aman.');
            }
        } catch (\Exception $e) {
            TipeLayanan::where('id_produk', $produk->id_produk)->update(['status' => 'nonaktif']);
            $produk->update(['status' => 'nonaktif']);
            $this->setSessionFlash('success', 'Produk diubah menjadi non-aktif agar data transaksi tetap aman.');
        }

        return redirect('/menu_produk_digital');
    }

    // beli() dan proses_checkout() dihapus — platform hanya pakai proses_checkout_premium()

    public function produk_terjual()
    {
        $user_id = Auth::id();
        $role = User::find($user_id);

        if ($role->role_id == 1) {
            // Admin sees all sold products
            $produk = ProdukModel::withSum('produk_terjual', 'jumlah_terjual')
                ->get()
                ->filter(function ($item) {
                    return $item->produk_terjual_sum_jumlah_terjual > 0;
                });
        } else if ($role->role_id == 3) {
            // Seller sees only their own sold products
            $toko = Toko::where('user_id', $user_id)->first();
            $toko_id = $toko ? $toko->id_toko : 0;
            $produk = ProdukModel::where('id_toko', $toko_id)
                ->withSum('produk_terjual', 'jumlah_terjual')
                ->get()
                ->filter(function ($item) {
                    return $item->produk_terjual_sum_jumlah_terjual > 0;
                });
        } else {
            abort(403);
        }

        return view('produk_digital.produk_terjual', compact('produk'));
    }

    // download_produk() dihapus — tidak ada lagi produk biasa/ZIP

    public function proses_checkout_premium(Request $request)
    {
        $id_varian = $request->input('id_varian');
        $kode_voucher = strtoupper(trim((string) $request->input('kode_voucher')));
        $idCustomerUser = Auth::id();

        $customer = CustomerModel::where('user_id', $idCustomerUser)->first();
        if (!$customer) {
            return redirect()->back()->with('error', 'Customer profile not found.');
        }

        if (empty($customer->nomor_telepon) || empty($customer->user->name)) {
            return redirect('profile_customer/' . $idCustomerUser)->with('error', 'Silakan lengkapi nama dan nomor telepon WhatsApp Anda di profil terlebih dahulu sebelum melakukan pembelian.');
        }

        $id_customer = $customer->id;

        try {
            $pembelian = \Illuminate\Support\Facades\DB::transaction(function () use ($id_varian, $id_customer, $kode_voucher) {
                $stok = \App\Models\StokAkun::where('id_varian', $id_varian)
                    ->where('status', \App\Enums\StokStatus::TERSEDIA)
                    ->orderBy('created_at', 'asc')
                    ->lockForUpdate()
                    ->first();

                if (!$stok) {
                    throw new \App\Exceptions\StokHabisException('Stok Habis');
                }

                $varian = \App\Models\VarianLayanan::with('tipeLayanan.produk')->findOrFail($id_varian);
                $harga_varian = (float) $varian->harga;
                $harga_saat_beli = $harga_varian;
                $nominal_diskon = 0;
                $voucher_dipakai = null;

                // Process Voucher if provided
                if (!empty($kode_voucher)) {
                    $voucher = \App\Models\Voucher::where('kode', $kode_voucher)->first();

                    if (!$voucher || !$voucher->is_active) {
                        throw new \Exception("Kode voucher '{$kode_voucher}' tidak valid atau tidak aktif.");
                    }

                    $now = now();
                    if ($voucher->berlaku_dari && $now->lt($voucher->berlaku_dari)) {
                        throw new \Exception("Voucher '{$kode_voucher}' belum berlaku.");
                    }

                    if ($voucher->berlaku_sampai && $now->gt($voucher->berlaku_sampai)) {
                        throw new \Exception("Voucher '{$kode_voucher}' sudah kedaluwarsa.");
                    }

                    if ($voucher->kuota_total !== null && $voucher->kuota_terpakai >= $voucher->kuota_total) {
                        throw new \Exception("Kuota voucher '{$kode_voucher}' telah habis.");
                    }

                    // Scope check
                    $idTokoProduk = $varian->tipeLayanan?->produk?->id_toko;
                    if ($voucher->scope === 'toko_spesifik' && $voucher->id_toko != $idTokoProduk) {
                        throw new \Exception("Voucher '{$kode_voucher}' tidak berlaku untuk toko produk ini.");
                    }

                    // Minimal transaction check
                    if ($harga_varian < (float) $voucher->minimal_transaksi) {
                        $minRp = number_format((float) $voucher->minimal_transaksi, 0, ',', '.');
                        throw new \Exception("Minimal transaksi untuk voucher ini adalah Rp {$minRp}.");
                    }

                    // Auto-claim if not claimed yet
                    $existingKlaim = \App\Models\VoucherKlaim::where('id_voucher', $voucher->id_voucher)
                        ->where('id_customer', $id_customer)
                        ->first();

                    if (!$existingKlaim) {
                        \App\Models\VoucherKlaim::create([
                            'id_voucher' => $voucher->id_voucher,
                            'id_customer' => $id_customer,
                            'id_pembelian' => null,
                            'created_at' => now(),
                        ]);
                    }

                    // Calculate discount
                    if ($voucher->tipe_diskon === 'persen') {
                        $potongan = ($harga_varian * (float) $voucher->nilai_diskon) / 100.0;
                        if ($voucher->maksimal_potongan !== null) {
                            $potongan = min($potongan, (float) $voucher->maksimal_potongan);
                        }
                    } else {
                        $potongan = (float) $voucher->nilai_diskon;
                    }

                    $nominal_diskon = min($harga_varian, max(0.0, $potongan));
                    $harga_saat_beli = max(0.0, $harga_varian - $nominal_diskon);
                    $voucher_dipakai = $voucher->id_voucher;
                }

                $reserved_expired_at = now()->addMinutes(15);

                $stok->update([
                    'status' => \App\Enums\StokStatus::RESERVED,
                    'reserved_at' => now(),
                    'reserved_expired_at' => $reserved_expired_at,
                ]);

                $pembelian = \App\Models\Pembelian::create([
                    'order_id' => (string) \Illuminate\Support\Str::ulid(),
                    'id_customer' => $id_customer,
                    'id_varian' => $id_varian,
                    'id_stok' => $stok->id_stok,
                    'harga_saat_beli' => $harga_saat_beli,
                    'id_voucher_dipakai' => $voucher_dipakai,
                    'nominal_diskon' => $nominal_diskon,
                    'status' => \App\Enums\PembelianStatus::PENDING,
                    'reserved_until' => $reserved_expired_at,
                ]);

                $stok->update([
                    'id_pembelian' => $pembelian->id_pembelian,
                ]);

                return $pembelian;
            });

            return redirect()->route('metode_pembayaran', $pembelian->order_id);

        } catch (\App\Exceptions\StokHabisException $e) {
            return redirect()->back()->with('error', 'Stok Habis');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function get_stok_varian(int $id_varian)
    {
        $stok = \App\Models\StokAkun::where('id_varian', $id_varian)
            ->where('status', \App\Enums\StokStatus::TERSEDIA)
            ->count();

        return response()->json([
            'id_varian' => $id_varian,
            'stok' => $stok
        ]);
    }

    // extract_screenshots() dan proses_extract_screenshots() dihapus — tidak ada lagi produk biasa

    // === 4. Customer Browsing (Daftar Toko & Katalog Scoped) ===
    public function daftar_toko()
    {
        $shops = Toko::where('status', 'aktif')->paginate(12);
        return view('customer.daftar_toko', compact('shops'));
    }

    /**
     * Katalog toko per-toko untuk Customer.
     * Redirect ke PremiumCustomerController@katalog dengan filter id_toko.
     * Scoping: hanya produk premium milik toko tersebut yang tampil.
     */
    public function katalog_toko($id_toko)
    {
        // Validasi toko aktif
        Toko::where('id_toko', $id_toko)->where('status', 'aktif')->firstOrFail();
        // Delegate ke premium catalog dengan filter toko
        return redirect()->route('premium.katalog', ['id_toko' => $id_toko]);
    }
}
