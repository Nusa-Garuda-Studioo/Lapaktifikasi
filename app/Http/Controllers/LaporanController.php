<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Models\User;
use App\Services\Laporan\LaporanService;
use App\Services\Telegram\NotificationRouter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class LaporanController extends Controller
{
    protected LaporanService $laporanService;

    public function __construct(LaporanService $laporanService)
    {
        $this->laporanService = $laporanService;
    }

    // Customer: list reports and display form
    public function index()
    {
        $userId = Auth::id();
        $laporan = app(\App\Services\Laporan\TicketAccess::class)->scope(Laporan::with(['pesan']), Auth::user())
            ->orderBy('created_at', 'desc')
            ->get();
        return view('laporan.customer_index', compact('laporan'));
    }

    // Customer: store report
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'judul' => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'order_id' => 'required|string|max:30',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ], [
            'judul.required' => 'Judul laporan harus diisi.',
            'deskripsi.required' => 'Deskripsi laporan harus diisi.',
            'gambar.image' => 'File harus berupa gambar.',
            'gambar.mimes' => 'Format gambar harus JPG, PNG, GIF, atau WebP.',
            'gambar.max' => 'Ukuran gambar maksimal 5MB.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $idempotency = app(\App\Services\IdempotencyService::class);
        $idemKey = $idempotency->extractKey($request);

        $gambarPath = null;
        if ($request->hasFile('gambar')) {
            $file = $request->file('gambar');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $filename = time() . '_' . \Illuminate\Support\Str::random(10) . '.' . $ext;

            $targetDir = public_path('assets/img/laporan');
            if (!file_exists($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            $file->move($targetDir, $filename);
            $gambarPath = $filename;
        }

        try {
            $outcome = $idempotency->execute(
                'laporan_store_' . Auth::id(),
                $idemKey,
                function () use ($request, $gambarPath) {
                    $laporan = $this->laporanService->createTicket(Auth::user(), [
                        'judul' => $request->input('judul'),
                        'deskripsi' => $request->input('deskripsi'),
                        'order_id' => $request->input('order_id'),
                        'gambar' => $gambarPath,
                        'sumber' => 'web',
                    ]);

                    return [
                        'laporan_id' => $laporan->id,
                        'was_existing_active' => (bool) $laporan->getAttribute('was_existing_active'),
                    ];
                }
            );

            $result = $outcome['result'];

            // Jika ternyata tiket aktif sudah ada sebelumnya atau replay idempotency, bersihkan file baru yang tidak dipakai
            if (($outcome['replayed'] || !empty($result['was_existing_active'])) && $gambarPath) {
                $full = public_path('assets/img/laporan/' . $gambarPath);
                if (file_exists($full)) {
                    @unlink($full);
                }
            }

            if (!empty($result['was_existing_active'])) {
                Session::flash('info', 'Anda sudah memiliki tiket laporan aktif untuk pesanan ini. Silakan lanjutkan percakapan di thread berikut.');
                return redirect()->route('laporan.show', $result['laporan_id']);
            }

            Session::flash('success', 'Laporan Anda berhasil dikirim.');
            return redirect()->route('customer.laporan');
        } catch (ValidationException $e) {
            if ($gambarPath && file_exists(public_path('assets/img/laporan/' . $gambarPath))) {
                @unlink(public_path('assets/img/laporan/' . $gambarPath));
            }
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Throwable $e) {
            if ($gambarPath && file_exists(public_path('assets/img/laporan/' . $gambarPath))) {
                @unlink(public_path('assets/img/laporan/' . $gambarPath));
            }
            return redirect()->back()->with('error', 'Gagal mengirim laporan. Silakan coba lagi.')->withInput();
        }
    }

    // Show thread conversation
    public function show($id)
    {
        $laporan = Laporan::with(['user.customer', 'pesan.sender'])->findOrFail($id);
        $user = Auth::user();

        $this->authorizeTicketAccess($laporan, $user);

        $context = app(NotificationRouter::class)->resolveTicketContext($laporan);

        return view('laporan.show', compact('laporan', 'context'));
    }

    // Post reply in ticket thread (mendukung AJAX tanpa reload & proteksi anti-double-click)
    public function store_pesan(Request $request, $id)
    {
        $laporan = Laporan::findOrFail($id);
        $user = Auth::user();

        $this->authorizeTicketAccess($laporan, $user);

        if ($laporan->status === 'selesai') {
            $closedMsg = 'Tiket ini sudah diselesaikan sehingga tidak dapat menerima balasan baru.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'is_closed' => true,
                    'status' => 'selesai',
                    'message' => $closedMsg,
                ], 409);
            }
            return redirect()->route('laporan.show', $laporan->id)->with('error', $closedMsg);
        }

        $validator = Validator::make($request->all(), [
            'pesan' => 'required|string|max:5000',
            'lampiran' => 'nullable|file|mimes:jpeg,png,jpg,gif,webp,pdf|max:5120',
        ], [
            'pesan.required' => 'Pesan balasan tidak boleh kosong.',
            'lampiran.mimes' => 'Format berkas lampiran harus JPG, PNG, GIF, WebP, atau PDF.',
            'lampiran.max' => 'Ukuran lampiran maksimal 5MB.',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors(),
                ], 422);
            }
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $idempotency = app(\App\Services\IdempotencyService::class);
        $idemKey = $idempotency->extractKey($request);

        $lampiranPath = null;
        if ($request->hasFile('lampiran')) {
            $file = $request->file('lampiran');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $filename = time() . '_' . \Illuminate\Support\Str::random(10) . '.' . $ext;
            $targetDir = public_path('assets/img/laporan');
            if (!file_exists($targetDir)) {
                mkdir($targetDir, 0755, true);
            }
            $file->move($targetDir, $filename);
            $lampiranPath = $filename;
        }

        try {
            $outcome = $idempotency->execute(
                "laporan_pesan_{$laporan->id}_{$user->id}",
                $idemKey,
                function () use ($laporan, $user, $request, $lampiranPath) {
                    $pesan = $this->laporanService->addMessage(
                        $laporan,
                        $user,
                        $request->input('pesan'),
                        'web',
                        $lampiranPath
                    );
                    return $pesan->id;
                }
            );

            if ($outcome['replayed'] && $lampiranPath && file_exists(public_path('assets/img/laporan/' . $lampiranPath))) {
                @unlink(public_path('assets/img/laporan/' . $lampiranPath));
            }

            $pesan = \App\Models\LaporanPesan::with('sender')->find($outcome['result']);
            $freshLaporan = $laporan->fresh();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'replayed' => $outcome['replayed'],
                    'message' => 'Pesan balasan berhasil dikirim.',
                    'ticket_status' => $freshLaporan->status,
                    'first_response_at' => $freshLaporan->first_response_at?->format('d M Y, H:i'),
                    'pesan' => $pesan ? [
                        'id' => $pesan->id,
                        'sender_user_id' => $pesan->sender_user_id,
                        'sender_name' => $pesan->sender?->name ?? 'Pengguna',
                        'sender_role' => $pesan->sender_role,
                        'body' => $pesan->body,
                        'sumber' => $pesan->sumber,
                        'lampiran_url' => $pesan->lampiran ? asset('assets/img/laporan/' . $pesan->lampiran) : null,
                        'lampiran_is_pdf' => $pesan->lampiran ? str_ends_with(strtolower($pesan->lampiran), '.pdf') : false,
                        'created_at_formatted' => $pesan->created_at?->format('d M Y, H:i'),
                    ] : null,
                ]);
            }

            Session::flash('success', 'Pesan balasan berhasil dikirim.');
            return redirect()->route('laporan.show', $laporan->id);
        } catch (ValidationException $e) {
            if ($lampiranPath && file_exists(public_path('assets/img/laporan/' . $lampiranPath))) {
                @unlink(public_path('assets/img/laporan/' . $lampiranPath));
            }
            $firstErr = collect($e->errors())->flatten()->first() ?? 'Gagal mengirim pesan.';
            $freshStatus = $laporan->fresh()?->status;
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'is_closed' => $freshStatus === 'selesai',
                    'status' => $freshStatus,
                    'message' => $firstErr,
                ], $freshStatus === 'selesai' ? 409 : 422);
            }
            return redirect()->route('laporan.show', $laporan->id)->with('error', $firstErr);
        } catch (\Throwable $e) {
            if ($lampiranPath && file_exists(public_path('assets/img/laporan/' . $lampiranPath))) {
                @unlink(public_path('assets/img/laporan/' . $lampiranPath));
            }
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Terjadi kendala saat mengirim balasan.'], 500);
            }
            return redirect()->back()->with('error', 'Terjadi kendala saat mengirim balasan.');
        }
    }

    // Admin: list all reports
    public function admin_index()
    {
        $laporan = Laporan::with(['user.customer', 'pesan'])->orderBy('created_at', 'desc')->get();
        return view('laporan.admin_index', compact('laporan'));
    }

    // Admin: update report status
    public function update_status(Request $request, $id)
    {
        $laporan = Laporan::findOrFail($id);
        $status = $request->input('status');

        if (in_array($status, ['pending', 'proses', 'selesai'], true)) {
            $updated = $this->laporanService->updateStatus(
                $laporan,
                Auth::user(),
                $status,
                'web_admin',
                'Status diupdate via dashboard admin web'
            );

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'status' => $updated->status,
                    'is_closed' => $updated->status === 'selesai',
                    'message' => 'Status laporan berhasil diupdate.',
                ]);
            }

            Session::flash('success', 'Status laporan berhasil diupdate.');
        } else {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Status laporan tidak valid.'], 422);
            }
            Session::flash('error', 'Status laporan tidak valid.');
        }

        return redirect()->back();
    }

    /**
     * Otorisasi hak akses user ke tiket.
     */
    protected function authorizeTicketAccess(Laporan $laporan, User $user): void
    {
        abort_unless(app(\App\Services\Laporan\TicketAccess::class)->canView($user, $laporan), 403);
    }
}
