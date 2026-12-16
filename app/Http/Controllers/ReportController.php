<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Report;
use App\Models\ReportTimeline;
use App\Models\ReportSupport;
use App\Models\ReportMessage;
use App\Models\AuditUnmaskLog;
use App\Rules\Turnstile;
use App\Services\ActivityLogger;
use App\Services\TurnstileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    public function create()
    {
        $categories = Category::orderBy('name', 'asc')->get();
        return view('reports.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'        => ['required', 'string', 'max:255'],
            'category_id'  => ['required', 'exists:categories,id'],
            'address'      => ['required', 'string'],
            'latitude'     => ['nullable', 'numeric'],
            'longitude'    => ['nullable', 'numeric'],
            'description'  => ['required', 'string'],
            'is_anonymous' => ['nullable', 'boolean'],
            'agreement'    => ['accepted'],
            'photo'        => ['nullable', 'image', 'mimes:jpeg,png,webp,jpg', 'max:5120'],
            TurnstileService::RESPONSE_FIELD => [new Turnstile('create_report')],
        ], [
            'title.required'       => 'Judul pengaduan wajib diisi.',
            'category_id.required' => 'Silakan pilih klasifikasi kategori masalah.',
            'address.required'     => 'Alamat atau patokan lokasi wajib dicantumkan.',
            'description.required' => 'Uraian deskripsi masalah wajib diisi.',
            'agreement.accepted'   => 'Anda wajib menyetujui pernyataan kebenaran data faktual.',
            'photo.image'          => 'Berkas bukti harus berupa gambar.',
            'photo.max'            => 'Ukuran foto maksimal adalah 5 MB.',
        ]);

        $imageUrl = null;
        if ($request->hasFile('photo')) {
            $imageUrl = $this->sanitizeAndStoreImage($request->file('photo'));
        }

        $ticket = Report::generateTicketNumber();

        $report = Report::create([
            'ticket_number' => $ticket,
            'user_id'       => Auth::id(),
            'category_id'   => $validated['category_id'],
            'title'         => $validated['title'],
            'description'   => $validated['description'],
            'address'       => $validated['address'],
            'latitude'      => $validated['latitude'] ?? null,
            'longitude'     => $validated['longitude'] ?? null,
            'image_url'     => $imageUrl,
            'is_anonymous'  => $request->boolean('is_anonymous'),
            'status'        => 'pending',
            'upvotes_count' => 0,
        ]);

        ReportTimeline::create([
            'report_id'  => $report->id,
            'officer_id' => Auth::id(),
            'status'     => 'pending',
            'notes'      => 'Pengaduan resmi didaftarkan oleh pelapor dan masuk dalam antrean verifikasi petugas operasional.',
        ]);

        return redirect()->route('reports.show', $ticket)
            ->with('success', "Pengaduan berhasil diajukan dengan nomor tiket resmi #{$ticket}. Pantau status tindak lanjut berkala.");
    }

    public function show(string $ticket)
    {
        $report = Report::with([
            'category',
            'user',
            'timelines.officer',
            'messages.user',
            'unmaskLogs.admin',
            'latestUnmaskLog.admin',
        ])
        ->where('ticket_number', $ticket)
        ->firstOrFail();

        $user = Auth::user();
        $hasSupported = $user ? $report->isSupportedBy($user) : false;
        $isOfficerOrAdmin = $user && ($user->isOfficer() || $user->isAdmin());

        return view('reports.show', compact('report', 'hasSupported', 'isOfficerOrAdmin'));
    }

    public function sendMessage(Request $request, string $ticket)
    {
        $report = Report::where('ticket_number', $ticket)->firstOrFail();
        $user = Auth::user();

        // Hak akses: hanya pelapor asli, petugas, atau admin
        $isAuthor = $user->id === $report->user_id;
        $isOfficerOrAdmin = $user->isOfficer() || $user->isAdmin();

        if (!$isAuthor && !$isOfficerOrAdmin) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk mengirim pesan klarifikasi pada laporan ini.');
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:2000'],
        ], [
            'message.required' => 'Pesan klarifikasi tidak boleh kosong.',
            'message.min'      => 'Pesan minimal berisi 2 karakter.',
            'message.max'      => 'Pesan maksimal berisi 2000 karakter.',
        ]);

        ReportMessage::create([
            'report_id' => $report->id,
            'user_id'   => $user->id,
            'message'   => strip_tags($validated['message']),
        ]);

        return redirect()->to(route('reports.show', $ticket) . '#ruang-klarifikasi')
            ->with('success', 'Pesan klarifikasi resmi berhasil dikirim melalui saluran terlindungi.');
    }

    public function unmaskReporter(Request $request, string $ticket)
    {
        $report = Report::where('ticket_number', $ticket)->firstOrFail();
        $user = Auth::user();

        if (!$user->isAdmin()) {
            abort(403, 'Akses Ditolak. Hanya Administrator Sistem yang berwenang membuka identitas pelapor untuk kebutuhan audit hukum.');
        }

        $validated = $request->validate([
            'reason'       => ['required', 'string', 'min:10', 'max:500'],
            'confirmation' => ['accepted'],
        ], [
            'reason.required'       => 'Alasan kebutuhan pembukaan identitas audit wajib diisi.',
            'reason.min'            => 'Alasan kebutuhan audit wajib dijelaskan secara rinci minimal 10 karakter.',
            'confirmation.accepted' => 'Anda wajib menyetujui pernyataan tanggung jawab audit.',
        ]);

        AuditUnmaskLog::create([
            'report_id'  => $report->id,
            'admin_id'   => $user->id,
            'reason'     => $validated['reason'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        app(ActivityLogger::class)->log('identity_unmasked', 'Administrator membuka identitas pelapor untuk kebutuhan audit.', [
            'user'     => $user,
            'metadata' => [
                'report_id' => $report->id,
                'ticket'    => $report->ticket_number,
            ],
        ]);

        return redirect()->to(route('reports.show', $ticket) . '#audit-identitas')
            ->with('success', 'Akses audit identitas pelapor berhasil dibuka. Tindakan ini telah dicatat permanen dalam Security Audit Trail.');
    }

    public function toggleSupport(Request $request, string $ticket)
    {
        $report = Report::where('ticket_number', $ticket)->firstOrFail();
        $userId = Auth::id();

        $existing = ReportSupport::where('report_id', $report->id)
            ->where('user_id', $userId)
            ->first();

        if ($existing) {
            $existing->delete();
            $report->decrement('upvotes_count');
            return back()->with('info', 'Dukungan Anda pada laporan ini telah ditarik.');
        } else {
            ReportSupport::create([
                'report_id' => $report->id,
                'user_id'   => $userId,
            ]);
            $report->increment('upvotes_count');
            return back()->with('success', 'Terima kasih. Dukungan Anda membantu meningkatkan prioritas penanganan masalah ini.');
        }
    }

    public function myReports()
    {
        $user = Auth::user();

        $stats = [
            'total'       => $user->reports()->count(),
            'pending'     => $user->reports()->where('status', 'pending')->count(),
            'in_progress' => $user->reports()->where('status', 'in_progress')->count(),
            'resolved'    => $user->reports()->where('status', 'resolved')->count(),
        ];

        $myReports = $user->reports()
            ->with('category')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('reports.my_reports', compact('stats', 'myReports'));
    }

    public function updateStatus(Request $request, string $ticket)
    {
        $report = Report::where('ticket_number', $ticket)->firstOrFail();
        $user = Auth::user();

        if (!$user->isOfficer() && !$user->isAdmin()) {
            abort(403, 'Akses khusus petugas.');
        }

        $validated = $request->validate([
            'status'      => ['required', 'in:pending,in_progress,resolved,rejected'],
            'notes'       => ['required', 'string'],
            'proof_image' => ['nullable', 'image', 'mimes:jpeg,png,webp,jpg', 'max:5120'],
        ], [
            'status.required' => 'Status wajib dipilih.',
            'notes.required'  => 'Catatan resmi penanganan wajib ditulis.',
        ]);

        $proofUrl = null;
        if ($request->hasFile('proof_image')) {
            $path = $request->file('proof_image')->store('proofs', 'public');
            $proofUrl = 'storage/' . $path;
        }

        $report->update(['status' => $validated['status']]);

        ReportTimeline::create([
            'report_id'   => $report->id,
            'officer_id'  => $user->id,
            'status'      => $validated['status'],
            'notes'       => $validated['notes'],
            'proof_image' => $proofUrl,
        ]);

        return back()->with('success', 'Status penanganan pengaduan resmi berhasil diperbarui dan dicatat dalam audit trail.');
    }

    /**
     * Sanitasi gambar dan pembersihan metadata EXIF (GPS, Device info)
     * Standar Keamanan Sistem Informasi (KSI) untuk melindungi lokasi & privasi pelapor
     */
    protected function sanitizeAndStoreImage($uploadedFile): string
    {
        $extension = strtolower($uploadedFile->getClientOriginalExtension());
        $filename = 'reports/' . Str::random(40) . '.' . ($extension === 'png' ? 'png' : 'jpg');
        $fullPath = storage_path('app/public/' . $filename);

        if (!file_exists(dirname($fullPath))) {
            mkdir(dirname($fullPath), 0755, true);
        }

        // Jika library GD aktif, re-render gambar untuk membersihkan EXIF GPS & metadata perangkat
        if (function_exists('imagecreatefromjpeg') && in_array($extension, ['jpg', 'jpeg'])) {
            $img = @imagecreatefromjpeg($uploadedFile->getRealPath());
            if ($img !== false) {
                imagejpeg($img, $fullPath, 85);
                imagedestroy($img);
                return 'storage/' . $filename;
            }
        } elseif (function_exists('imagecreatefrompng') && $extension === 'png') {
            $img = @imagecreatefrompng($uploadedFile->getRealPath());
            if ($img !== false) {
                imagepng($img, $fullPath, 8);
                imagedestroy($img);
                return 'storage/' . $filename;
            }
        }

        // Fallback default upload jika GD tidak memproses format khusus
        $path = $uploadedFile->store('reports', 'public');
        return 'storage/' . $path;
    }
}
