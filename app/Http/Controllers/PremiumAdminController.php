<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Produk;
use App\Models\TipeLayanan;
use App\Models\VarianLayanan;
use App\Models\StokAkun;
use App\Models\Toko;
use App\Enums\StokStatus;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use App\Models\Pembayaran;
use App\Enums\PembelianStatus;
use App\Jobs\SendAccountInvoiceWhatsapp;

class PremiumAdminController extends Controller
{
    // === Halaman Inventaris Gabungan ===
    public function inventaris_index()
    {
        $user = Auth::user();
        if ($user->role_id == 1) {
            $produk = Produk::where('status', 'aktif')->where('tipe_produk', 'premium')->get();
            $tipeSemua = TipeLayanan::whereHas('produk', fn ($q) => $q->where('tipe_produk', 'premium'))->with('produk')->get();
            $tipeAktif = TipeLayanan::where('status', 'aktif')->whereHas('produk', fn ($q) => $q->where('tipe_produk', 'premium'))->with('produk')->get();
            $varianSemua = VarianLayanan::whereHas('tipeLayanan.produk', fn ($q) => $q->where('tipe_produk', 'premium'))->with('tipeLayanan.produk')->get();
            $varianAktif = VarianLayanan::where('status', 'aktif')->whereHas('tipeLayanan.produk', fn ($q) => $q->where('tipe_produk', 'premium'))->with('tipeLayanan.produk')->get();
            $stok = StokAkun::whereHas('varianLayanan.tipeLayanan.produk', fn ($q) => $q->where('tipe_produk', 'premium'))->with('varianLayanan.tipeLayanan.produk')->get();
        } else {
            $toko = Toko::where('user_id', $user->id)->firstOrFail();
            $produk = Produk::where('status', 'aktif')
                ->where('tipe_produk', 'premium')
                ->where('id_toko', $toko->id_toko)
                ->get();
            $tipeSemua = TipeLayanan::whereHas('produk', function ($q) use ($toko) {
                $q->where('id_toko', $toko->id_toko)->where('tipe_produk', 'premium');
            })->with('produk')->get();
            $tipeAktif = TipeLayanan::where('status', 'aktif')
                ->whereHas('produk', function ($q) use ($toko) {
                    $q->where('id_toko', $toko->id_toko)->where('tipe_produk', 'premium');
                })
                ->get();
            $varianSemua = VarianLayanan::whereHas('tipeLayanan.produk', function ($q) use ($toko) {
                $q->where('id_toko', $toko->id_toko)->where('tipe_produk', 'premium');
            })->with('tipeLayanan.produk')->get();
            $varianAktif = VarianLayanan::where('status', 'aktif')
                ->whereHas('tipeLayanan.produk', function ($q) use ($toko) {
                    $q->where('id_toko', $toko->id_toko)->where('tipe_produk', 'premium');
                })
                ->get();
            $stok = StokAkun::whereHas('varianLayanan.tipeLayanan.produk', function ($q) use ($toko) {
                $q->where('id_toko', $toko->id_toko)->where('tipe_produk', 'premium');
            })->with('varianLayanan.tipeLayanan.produk')->get();
        }
        return view('premium_admin.inventaris.index', compact('produk', 'tipeSemua', 'tipeAktif', 'varianSemua', 'varianAktif', 'stok'));
    }

    public function tipe_store(Request $request)
    {
        $user = Auth::user();
        $rules = [
            'id_produk' => 'required|exists:tbl_produk,id_produk',
            'nama_tipe' => 'required|max:50',
            'status' => 'required|in:aktif,nonaktif',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput($request->except('password'));
        }

        // Scope validation
        if ($user->role_id != 1) {
            $toko = Toko::where('user_id', $user->id)->firstOrFail();
            $prod = Produk::where('id_produk', $request->id_produk)->where('id_toko', $toko->id_toko)->first();
            if (!$prod) {
                abort(403, 'Unauthorized access.');
            }
        }

        TipeLayanan::create($request->only('id_produk', 'nama_tipe', 'status'));

        Session::flash('success', 'Berhasil menambahkan tipe layanan.');
        return redirect()->route('premium.inventaris.index', ['tab' => 'tipe']);
    }

    public function tipe_update(Request $request, $id)
    {
        $user = Auth::user();
        $tipe = TipeLayanan::findOrFail($id);

        // Scope check existing
        if ($user->role_id != 1) {
            $toko = Toko::where('user_id', $user->id)->firstOrFail();
            if ($tipe->produk->id_toko != $toko->id_toko) {
                abort(403, 'Unauthorized access.');
            }
        }

        $rules = [
            'id_produk' => 'required|exists:tbl_produk,id_produk',
            'nama_tipe' => 'required|max:50',
            'status' => 'required|in:aktif,nonaktif',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput($request->except('password'));
        }

        // Scope validation for new product
        if ($user->role_id != 1) {
            $toko = Toko::where('user_id', $user->id)->firstOrFail();
            $prod = Produk::where('id_produk', $request->id_produk)->where('id_toko', $toko->id_toko)->first();
            if (!$prod) {
                abort(403, 'Unauthorized access.');
            }
        }

        $tipe->update($request->only('id_produk', 'nama_tipe', 'status'));

        Session::flash('success', 'Berhasil memperbarui tipe layanan.');
        return redirect()->route('premium.inventaris.index', ['tab' => 'tipe']);
    }

    public function tipe_destroy($id)
    {
        $user = Auth::user();
        $tipe = TipeLayanan::findOrFail($id);

        // Scope check
        if ($user->role_id != 1) {
            $toko = Toko::where('user_id', $user->id)->firstOrFail();
            if ($tipe->produk->id_toko != $toko->id_toko) {
                abort(403, 'Unauthorized access.');
            }
        }

        try {
            $deletedFully = false;
            \Illuminate\Support\Facades\DB::transaction(function () use ($tipe, &$deletedFully) {
                $lockedTipe = TipeLayanan::where('id_tipe', $tipe->id_tipe)->lockForUpdate()->first();
                if (!$lockedTipe) {
                    return;
                }
                $varianIds = VarianLayanan::where('id_tipe', $lockedTipe->id_tipe)->lockForUpdate()->pluck('id_varian');
                StokAkun::whereIn('id_varian', $varianIds)->lockForUpdate()->get();
                $hasPurchases = \App\Models\Pembelian::whereIn('id_varian', $varianIds)->exists();

                if ($hasPurchases) {
                    StokAkun::whereIn('id_varian', $varianIds)->where('status', \App\Enums\StokStatus::TERSEDIA)->delete();
                    VarianLayanan::where('id_tipe', $lockedTipe->id_tipe)->update(['status' => 'nonaktif']);
                    $lockedTipe->update(['status' => 'nonaktif']);
                    return;
                }

                StokAkun::whereIn('id_varian', $varianIds)->delete();
                VarianLayanan::where('id_tipe', $lockedTipe->id_tipe)->delete();
                $lockedTipe->delete();
                $deletedFully = true;
            });

            if ($deletedFully) {
                Session::flash('success', 'Berhasil menghapus tipe layanan.');
            } else {
                Session::flash('success', 'Tipe layanan ini memiliki riwayat transaksi. Statusnya diubah menjadi non-aktif agar data pembeli tetap aman.');
            }
        } catch (\Exception $e) {
            $tipe->update(['status' => 'nonaktif']);
            Session::flash('success', 'Tipe layanan diubah menjadi non-aktif demi keamanan data riwayat transaksi.');
        }

        return redirect()->route('premium.inventaris.index', ['tab' => 'tipe']);
    }

    // === 2. CRUD Varian Layanan ===

    public function varian_store(Request $request)
    {
        $user = Auth::user();
        $rules = [
            'id_tipe' => 'required|exists:tbl_tipe_layanan,id_tipe',
            'nama_varian' => 'required|max:50',
            'durasi_hari' => 'required|integer|min:1',
            'harga' => 'required|numeric|min:0',
            'deskripsi' => 'nullable',
            'status' => 'required|in:aktif,nonaktif',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput($request->except('password'));
        }

        // Scope check
        if ($user->role_id != 1) {
            $toko = Toko::where('user_id', $user->id)->firstOrFail();
            $tipe = TipeLayanan::where('id_tipe', $request->id_tipe)
                ->whereHas('produk', function($q) use ($toko) {
                    $q->where('id_toko', $toko->id_toko);
                })->first();
            if (!$tipe) {
                abort(403, 'Unauthorized access.');
            }
        }

        VarianLayanan::create($request->only('id_tipe', 'nama_varian', 'durasi_hari', 'harga', 'deskripsi', 'status'));

        Session::flash('success', 'Berhasil menambahkan varian layanan.');
        return redirect()->route('premium.inventaris.index', ['tab' => 'varian']);
    }

    public function varian_update(Request $request, $id)
    {
        $user = Auth::user();
        $varian = VarianLayanan::findOrFail($id);

        // Scope check existing
        if ($user->role_id != 1) {
            $toko = Toko::where('user_id', $user->id)->firstOrFail();
            if ($varian->tipeLayanan->produk->id_toko != $toko->id_toko) {
                abort(403, 'Unauthorized access.');
            }
        }

        $rules = [
            'id_tipe' => 'required|exists:tbl_tipe_layanan,id_tipe',
            'nama_varian' => 'required|max:50',
            'durasi_hari' => 'required|integer|min:1',
            'harga' => 'required|numeric|min:0',
            'deskripsi' => 'nullable',
            'status' => 'required|in:aktif,nonaktif',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput($request->except('password'));
        }

        // Scope check new tipe
        if ($user->role_id != 1) {
            $toko = Toko::where('user_id', $user->id)->firstOrFail();
            $tipe = TipeLayanan::where('id_tipe', $request->id_tipe)
                ->whereHas('produk', function($q) use ($toko) {
                    $q->where('id_toko', $toko->id_toko);
                })->first();
            if (!$tipe) {
                abort(403, 'Unauthorized access.');
            }
        }

        // Cegah harga normal baru menjadi lebih rendah dari harga promo Event aktif
        if (\Illuminate\Support\Facades\Schema::hasTable('tbl_event_item')) {
            $activePromo = \App\Models\EventItem::where('id_varian', $varian->id_varian)
                ->where('status', 'approved')
                ->whereHas('event', fn ($q) => $q->where('is_active', true)->where('selesai_pada', '>=', now()))
                ->first();

            if ($activePromo && (float) $request->harga <= (float) $activePromo->harga_promo) {
                $promoRp = number_format((float) $activePromo->harga_promo, 0, ',', '.');
                return redirect()->back()
                    ->with('error', "Varian ini sedang mengikuti Event Promo dengan harga promo Rp {$promoRp}. Harga normal harus lebih tinggi dari harga promo aktif.")
                    ->withInput();
            }
        }

        $varian->update($request->only('id_tipe', 'nama_varian', 'durasi_hari', 'harga', 'deskripsi', 'status'));

        Session::flash('success', 'Berhasil memperbarui varian layanan.');
        return redirect()->route('premium.inventaris.index', ['tab' => 'varian']);
    }

    public function varian_destroy($id)
    {
        $user = Auth::user();
        $varian = VarianLayanan::findOrFail($id);

        // Scope check
        if ($user->role_id != 1) {
            $toko = Toko::where('user_id', $user->id)->firstOrFail();
            if ($varian->tipeLayanan->produk->id_toko != $toko->id_toko) {
                abort(403, 'Unauthorized access.');
            }
        }

        try {
            $deletedFully = false;
            \Illuminate\Support\Facades\DB::transaction(function () use ($varian, &$deletedFully) {
                $lockedVarian = VarianLayanan::where('id_varian', $varian->id_varian)->lockForUpdate()->first();
                if (!$lockedVarian) {
                    return;
                }
                StokAkun::where('id_varian', $lockedVarian->id_varian)->lockForUpdate()->get();
                $hasPurchases = \App\Models\Pembelian::where('id_varian', $lockedVarian->id_varian)->exists();

                if ($hasPurchases) {
                    StokAkun::where('id_varian', $lockedVarian->id_varian)->where('status', \App\Enums\StokStatus::TERSEDIA)->delete();
                    $lockedVarian->update(['status' => 'nonaktif']);
                    return;
                }

                StokAkun::where('id_varian', $lockedVarian->id_varian)->delete();
                $lockedVarian->delete();
                $deletedFully = true;
            });

            if ($deletedFully) {
                Session::flash('success', 'Berhasil menghapus varian layanan.');
            } else {
                Session::flash('success', 'Varian ini memiliki riwayat transaksi. Status varian diubah menjadi non-aktif agar data pembeli tetap aman.');
            }
        } catch (\Exception $e) {
            $varian->update(['status' => 'nonaktif']);
            Session::flash('success', 'Varian diubah menjadi non-aktif agar data transaksi tetap aman.');
        }

        return redirect()->route('premium.inventaris.index', ['tab' => 'varian']);
    }

    // === 3. CRUD Stok Akun (Single + Bulk) ===

    private function buildStockSignature(string $emailUsername, string $password, ?string $catatan): string
    {
        return hash('sha256', strtolower(trim($emailUsername)) . "\0" . trim($password) . "\0" . strtolower(trim((string) ($catatan ?? ''))));
    }

    public function stok_store(Request $request)
    {
        $user = Auth::user();
        $rules = [
            'id_varian' => 'required|exists:tbl_varian_layanan,id_varian',
            'email_username' => 'required|string|max:150',
            'password' => 'required|string|max:255',
            'catatan' => 'nullable|string|max:500',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput($request->except('password'));
        }

        // Scope check
        if ($user->role_id != 1) {
            $toko = Toko::where('user_id', $user->id)->firstOrFail();
            $varian = VarianLayanan::where('id_varian', $request->id_varian)
                ->whereHas('tipeLayanan.produk', function($q) use ($toko) {
                    $q->where('id_toko', $toko->id_toko);
                })->first();
            if (!$varian) {
                abort(403, 'Unauthorized access.');
            }
        }

        $idempotency = app(\App\Services\IdempotencyService::class);
        $idemKey = $idempotency->extractKey($request);

        $outcome = $idempotency->execute(
            'stok_store_' . $user->id,
            $idemKey,
            function () use ($request) {
                $email = trim((string) $request->email_username);
                $password = trim((string) $request->password);
                $catatan = $request->filled('catatan') ? trim((string) $request->catatan) : null;
                $targetSig = $this->buildStockSignature($email, $password, $catatan);

                return \Illuminate\Support\Facades\DB::transaction(function () use ($request, $email, $password, $catatan, $targetSig) {
                    $activeSameEmail = StokAkun::where('id_varian', $request->id_varian)
                        ->whereIn('status', [StokStatus::TERSEDIA, StokStatus::RESERVED])
                        ->where('email_username', $email)
                        ->lockForUpdate()
                        ->get();

                    foreach ($activeSameEmail as $existing) {
                        $existingSig = $this->buildStockSignature(
                            (string) $existing->email_username,
                            (string) $existing->password_encrypted,
                            $existing->catatan
                        );
                        if ($existingSig === $targetSig) {
                            return ['duplicate' => true];
                        }
                    }

                    StokAkun::create([
                        'id_varian' => $request->id_varian,
                        'email_username' => $email,
                        'password_encrypted' => $password,
                        'catatan' => $catatan,
                        'status' => StokStatus::TERSEDIA,
                    ]);

                    return ['duplicate' => false];
                });
            }
        );

        if (!empty($outcome['result']['duplicate']) && !$outcome['replayed']) {
            Session::flash('error', 'Stok identik (email/username, password, dan catatan yang sama persis) sudah ada di stok aktif varian ini. Jika ini akun sharing, bedakan kolom catatan (misal: Profil 1, Profil 2).');
            return redirect()->route('premium.inventaris.index', ['tab' => 'stok']);
        }

        Session::flash('success', 'Berhasil menambahkan stok akun.');
        return redirect()->route('premium.inventaris.index', ['tab' => 'stok']);
    }

    public function stok_bulk_store(Request $request)
    {
        $user = Auth::user();
        $rules = [
            'id_varian' => 'required|exists:tbl_varian_layanan,id_varian',
            'bulk_data' => 'required|string',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput($request->except('password'));
        }

        // Scope check
        if ($user->role_id != 1) {
            $toko = Toko::where('user_id', $user->id)->firstOrFail();
            $varian = VarianLayanan::where('id_varian', $request->id_varian)
                ->whereHas('tipeLayanan.produk', function($q) use ($toko) {
                    $q->where('id_toko', $toko->id_toko);
                })->first();
            if (!$varian) {
                abort(403, 'Unauthorized access.');
            }
        }

        $idempotency = app(\App\Services\IdempotencyService::class);
        $idemKey = $idempotency->extractKey($request);

        $outcome = $idempotency->execute(
            'stok_bulk_store_' . $user->id,
            $idemKey,
            function () use ($request) {
                $lines = explode("\n", str_replace("\r", '', (string) $request->bulk_data));
                $parsedRows = [];
                $invalidLines = [];

                foreach ($lines as $idx => $rawLine) {
                    $trimmed = trim($rawLine);
                    if ($trimmed === '') {
                        continue;
                    }
                    $parts = explode('|', $trimmed);
                    $email = isset($parts[0]) ? trim($parts[0]) : '';
                    $password = isset($parts[1]) ? trim($parts[1]) : '';
                    $catatan = isset($parts[2]) && trim($parts[2]) !== '' ? trim($parts[2]) : null;

                    if (count($parts) < 2 || $email === '' || $password === '' || mb_strlen($email) > 150) {
                        $invalidLines[] = $idx + 1;
                        continue;
                    }

                    $parsedRows[] = [
                        'email' => $email,
                        'password' => $password,
                        'catatan' => $catatan,
                        'sig' => $this->buildStockSignature($email, $password, $catatan),
                    ];
                }

                $inserted = 0;
                $duplicatesSkipped = 0;

                if (!empty($parsedRows)) {
                    \Illuminate\Support\Facades\DB::transaction(function () use ($request, $parsedRows, &$inserted, &$duplicatesSkipped) {
                        $activeStocks = StokAkun::where('id_varian', $request->id_varian)
                            ->whereIn('status', [StokStatus::TERSEDIA, StokStatus::RESERVED])
                            ->lockForUpdate()
                            ->get();

                        $existingSigs = [];
                        foreach ($activeStocks as $st) {
                            $existingSigs[$this->buildStockSignature((string) $st->email_username, (string) $st->password_encrypted, $st->catatan)] = true;
                        }

                        foreach ($parsedRows as $row) {
                            if (isset($existingSigs[$row['sig']])) {
                                $duplicatesSkipped++;
                                continue;
                            }

                            StokAkun::create([
                                'id_varian' => $request->id_varian,
                                'email_username' => $row['email'],
                                'password_encrypted' => $row['password'],
                                'catatan' => $row['catatan'],
                                'status' => StokStatus::TERSEDIA,
                            ]);

                            $existingSigs[$row['sig']] = true;
                            $inserted++;
                        }
                    });
                }

                return [
                    'inserted' => $inserted,
                    'duplicates' => $duplicatesSkipped,
                    'invalid_lines' => $invalidLines,
                ];
            }
        );

        $res = $outcome['result'];
        $partsMsg = ["Berhasil menambahkan {$res['inserted']} stok akun."];
        if ($res['duplicates'] > 0) {
            $partsMsg[] = "{$res['duplicates']} duplikat identik dilewati (untuk akun sharing, bedakan catatan/profil).";
        }
        if (!empty($res['invalid_lines'])) {
            $sample = implode(', ', array_slice($res['invalid_lines'], 0, 5));
            $partsMsg[] = count($res['invalid_lines']) . " baris format tidak valid (baris: {$sample}).";
        }

        Session::flash($res['inserted'] > 0 ? 'success' : 'error', implode(' ', $partsMsg));
        return redirect()->route('premium.inventaris.index', ['tab' => 'stok']);
    }

    public function stok_decrypt($id)
    {
        $user = Auth::user();
        $stok = StokAkun::findOrFail($id);

        // Scope check
        if ($user->role_id != 1) {
            $toko = Toko::where('user_id', $user->id)->firstOrFail();
            if ($stok->varianLayanan->tipeLayanan->produk->id_toko != $toko->id_toko) {
                abort(403, 'Unauthorized access.');
            }
        }
        
        return response()->json([
            'email_username' => $stok->email_username,
            'password' => $stok->password_encrypted,
            'catatan' => $stok->catatan
        ]);
    }

    public function stok_destroy($id)
    {
        $user = Auth::user();
        $stok = StokAkun::findOrFail($id);

        // Scope check
        if ($user->role_id != 1) {
            $toko = Toko::where('user_id', $user->id)->firstOrFail();
            if ($stok->varianLayanan->tipeLayanan->produk->id_toko != $toko->id_toko) {
                abort(403, 'Unauthorized access.');
            }
        }

        $result = \Illuminate\Support\Facades\DB::transaction(function () use ($stok) {
            $lockedStok = StokAkun::where('id_stok', $stok->id_stok)->lockForUpdate()->first();
            if (!$lockedStok) {
                return ['ok' => true, 'message' => 'Stok sudah dihapus sebelumnya.'];
            }

            if ($lockedStok->status !== StokStatus::TERSEDIA) {
                $labelStatus = $lockedStok->status === StokStatus::TERJUAL ? 'sudah terjual' : 'sedang direservasi transaksi aktif';
                return ['ok' => false, 'message' => "Stok ini tidak dapat dihapus karena {$labelStatus}."];
            }

            $lockedStok->delete();
            return ['ok' => true, 'message' => 'Berhasil menghapus stok akun.'];
        });

        Session::flash($result['ok'] ? 'success' : 'error', $result['message']);
        return redirect()->route('premium.inventaris.index', ['tab' => 'stok']);
    }

    // === 4. Halaman Histori Penjualan ===
    public function histori_index(Request $request)
    {
        $user = Auth::user();
        
        $startDateInput = $request->input('start_date');
        $endDateInput = $request->input('end_date');
        $statusInput = $request->input('status');

        $startDate = null;
        $endDate = null;

        if ($startDateInput && $endDateInput) {
            try {
                $startDate = \Illuminate\Support\Carbon::parse($startDateInput)->startOfDay();
                $endDate = \Illuminate\Support\Carbon::parse($endDateInput)->endOfDay();
                
                if ($startDate->greaterThan($endDate)) {
                    return redirect()->back()->with('error', 'Tanggal mulai tidak boleh lebih besar dari tanggal akhir.');
                }
                
                if ($startDate->diffInDays($endDate) > 365) {
                    return redirect()->back()->with('error', 'Rentang tanggal maksimal adalah 1 tahun.');
                }
            } catch (\Exception $e) {
                return redirect()->back()->with('error', 'Format tanggal tidak valid.');
            }
        }

        if ($user->role_id == 1) {
            // Admin sees all Pembelian (orders)
            $query = \App\Models\Pembelian::with(['customer.user', 'logs', 'pembayaran', 'stokAkun.varianLayanan.tipeLayanan.produk', 'varianLayanan.tipeLayanan.produk']);

            if ($startDate && $endDate) {
                $query->whereBetween('created_at', [$startDate, $endDate]);
            }

            if ($statusInput) {
                $query->where('status', $statusInput);
            }

            $orders = $query->orderBy('created_at', 'desc')->get();
            
            return view('premium_admin.histori.index', compact('orders', 'user'));
        } else {
            // Seller sees all successful sales (both premium accounts & digital products)
            $toko = Toko::where('user_id', $user->id)->firstOrFail();
            $query = \App\Models\Pembelian::whereHas('varianLayanan.tipeLayanan.produk', function($q) use ($toko) {
                $q->where('id_toko', $toko->id_toko);
            })
            ->with(['varianLayanan.tipeLayanan.produk', 'stokAkun', 'customer.user', 'logs', 'pembayaran'])
            ->where('status', PembelianStatus::SUCCESS);

            if ($startDate && $endDate) {
                $query->whereBetween('created_at', [$startDate, $endDate]);
            }

            $orders = $query->orderBy('created_at', 'desc')->get();

            return view('premium_admin.histori.index', compact('orders', 'user'));
        }
    }

    // === 5. Retry Kirim Notifikasi WhatsApp Manual ===
    public function retryWa(Request $request, $id_pembayaran)
    {
        $lock = null;
        try {
            try {
                $lock = \Illuminate\Support\Facades\Cache::lock("retry_wa_{$id_pembayaran}", 10);
                if (!$lock->get()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Permintaan kirim ulang WA sedang diproses. Mohon tunggu sebentar.',
                    ], 429);
                }
            } catch (\Throwable $e) {
            }

            $result = \Illuminate\Support\Facades\DB::transaction(function () use ($id_pembayaran) {
                $pembayaran = Pembayaran::with('pembelian')->where('id_pembayaran', $id_pembayaran)->lockForUpdate()->firstOrFail();
                $pembelian = $pembayaran->pembelian;

                if (!$pembelian || $pembelian->status !== PembelianStatus::SUCCESS) {
                    return ['ok' => false, 'code' => 400, 'message' => 'Notifikasi WhatsApp hanya dapat dikirim untuk transaksi yang berstatus SUCCESS.'];
                }

                if ($pembayaran->wa_last_retry_at && $pembayaran->wa_last_retry_at->diffInSeconds(now()) < 60) {
                    $secondsLeft = max(1, 60 - (int) $pembayaran->wa_last_retry_at->diffInSeconds(now()));
                    return ['ok' => false, 'code' => 429, 'message' => "Mohon tunggu {$secondsLeft} detik lagi sebelum mencoba mengirim ulang."];
                }

                $pembayaran->wa_retry_count = $pembayaran->wa_retry_count + 1;
                $pembayaran->wa_last_retry_at = now();
                $pembayaran->wa_last_retry_by = Auth::id();
                $pembayaran->save();

                \App\Models\PembelianLog::create([
                    'id_pembelian' => $pembelian->id_pembelian,
                    'status_lama' => $pembelian->status->value ?? 'success',
                    'status_baru' => $pembelian->status->value ?? 'success',
                    'sumber_perubahan' => 'manual_admin',
                    'keterangan' => 'Retry pengiriman WA ke-' . $pembayaran->wa_retry_count,
                ]);

                $idPembelian = $pembelian->id_pembelian;
                \Illuminate\Support\Facades\DB::afterCommit(function () use ($idPembelian) {
                    SendAccountInvoiceWhatsapp::dispatch($idPembelian);
                });

                return [
                    'ok' => true,
                    'code' => 200,
                    'message' => 'Job pengiriman notifikasi WhatsApp berhasil didispatch!',
                    'wa_retry_count' => $pembayaran->wa_retry_count,
                    'wa_last_retry_at' => $pembayaran->wa_last_retry_at->toDateTimeString(),
                ];
            });

            return response()->json([
                'success' => $result['ok'],
                'message' => $result['message'],
                'wa_retry_count' => $result['wa_retry_count'] ?? null,
                'wa_last_retry_at' => $result['wa_last_retry_at'] ?? null,
            ], $result['code']);
        } finally {
            if ($lock) {
                try {
                    $lock->release();
                } catch (\Throwable $e) {
                }
            }
        }
    }

    // === 6. Check Payment Status Manual ke Gateway Server ===
    public function checkPaymentStatus(Request $request, $order_id)
    {
        $user = Auth::user();
        if ($user->role_id != 1) {
            return response()->json(['success' => false, 'message' => 'Hanya admin yang dapat mengecek status pembayaran secara manual.'], 403);
        }

        $lock = null;
        try {
            try {
                $lock = \Illuminate\Support\Facades\Cache::lock("admin_check_status_{$order_id}", 10);
                if (!$lock->get()) {
                    return response()->json(['success' => false, 'message' => 'Sinkronisasi status untuk pesanan ini sedang berjalan.'], 429);
                }
            } catch (\Throwable $e) {
            }

            $pembelian = \App\Models\Pembelian::where('order_id', $order_id)->firstOrFail();
            $gatewayName = $pembelian->payment_gateway ?? 'midtrans';

            $gateway = \App\Services\Gateways\PaymentGatewayFactory::make($gatewayName);
            $statusData = $gateway->verifyStatus($order_id, (int) round((float) $pembelian->harga_saat_beli));

            $paymentProcessor = app(\App\Services\PaymentProcessingService::class);

            if ($statusData['status'] === PembelianStatus::SUCCESS) {
                $paymentProcessor->markAsSuccess($pembelian, [
                    'payment_type' => $statusData['payment_type'] ?? $gatewayName,
                    'payment_gateway' => $gatewayName,
                    'gross_amount' => $statusData['gross_amount'] ?? $pembelian->harga_saat_beli,
                    'transaction_id' => $statusData['transaction_id'] ?? null,
                ]);
            } elseif (in_array($statusData['status'], [PembelianStatus::EXPIRED, PembelianStatus::FAILED], true)) {
                $paymentProcessor->markAsFailed($pembelian, $statusData['status']->value ?? 'failed', $gatewayName);
            }

            $pembelian->refresh();

            return response()->json([
                'success' => true,
                'message' => 'Status pembayaran berhasil disinkronisasi dengan server ' . ucfirst($gatewayName) . '.',
                'gateway' => $gatewayName,
                'status' => $pembelian->status->value ?? $pembelian->status,
                'awaiting_stock' => $pembelian->isAwaitingStockFulfillment(),
                'raw_status' => $statusData['raw_status'] ?? null,
                'data' => $statusData,
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Admin checkPaymentStatus error', [
                'order_id' => $order_id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memverifikasi status dengan gateway: ' . $e->getMessage(),
            ], 500);
        } finally {
            if ($lock) {
                try {
                    $lock->release();
                } catch (\Throwable $e) {
                }
            }
        }
    }

    // === 7. Penuhi Stok Otomatis untuk Order Telat Bayar (SUCCESS dengan id_stok = null) ===
    public function fulfillOutOfStock(Request $request, string $order_id)
    {
        $user = Auth::user();
        $pembelian = \App\Models\Pembelian::with('varianLayanan.tipeLayanan.produk')
            ->where('order_id', $order_id)
            ->firstOrFail();

        // Admin boleh memenuhi semua order; Seller hanya boleh memenuhi order milik tokonya sendiri
        if ($user->role_id != 1) {
            $toko = Toko::where('user_id', $user->id)->first();
            $orderTokoId = $pembelian->varianLayanan?->tipeLayanan?->produk?->id_toko;
            if (!$toko || (int) $toko->id_toko !== (int) $orderTokoId) {
                return response()->json(['success' => false, 'message' => 'Anda tidak berwenang memenuhi pesanan toko lain.'], 403);
            }
        }

        try {
            $res = app(\App\Services\PaymentProcessingService::class)->fulfillOutOfStockOrder($pembelian, $user);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json($res);
            }

            Session::flash('success', $res['message']);
            return redirect()->back();
        } catch (\RuntimeException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            Session::flash('error', $e->getMessage());
            return redirect()->back();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('fulfillOutOfStock error', ['order_id' => $order_id, 'error' => $e->getMessage()]);
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Terjadi kendala saat memenuhi stok pesanan.'], 500);
            }
            Session::flash('error', 'Terjadi kendala saat memenuhi stok pesanan.');
            return redirect()->back();
        }
    }
}
