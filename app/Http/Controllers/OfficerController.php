<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\ReportTimeline;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OfficerController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'pending');
        if (!in_array($tab, ['pending', 'in_progress', 'resolved', 'rejected'], true)) {
            $tab = 'pending';
        }

        $workStats = [
            'total'       => Report::count(),
            'pending'     => Report::where('status', 'pending')->count(),
            'in_progress' => Report::where('status', 'in_progress')->count(),
            'resolved'    => Report::where('status', 'resolved')->count(),
            'rejected'    => Report::where('status', 'rejected')->count(),
        ];

        $items = Report::with(['category', 'user'])
            ->where('status', $tab)
            ->orderBy('created_at', 'asc')
            ->get();

        return view('officer.index', compact('tab', 'workStats', 'items'));
    }

    public function quickAccept(Request $request, Report $report)
    {
        $officer = Auth::user();

        $report->update(['status' => 'in_progress']);

        ReportTimeline::create([
            'report_id'   => $report->id,
            'officer_id'  => $officer->id,
            'status'      => 'in_progress',
            'notes'       => 'Laporan telah diverifikasi oleh Petugas ' . $officer->name . '. Tim lapangan ditugaskan untuk persiapan penanganan fisik.',
        ]);

        return redirect()->route('officer.index', ['tab' => 'in_progress'])
            ->with('success', 'Laporan berhasil diverifikasi dan beralih ke status Sedang Ditindaklanjuti.');
    }

    public function updateStatus(Request $request, Report $report)
    {
        $officer = Auth::user();

        $validated = $request->validate([
            'status'      => ['required', 'in:in_progress,resolved,rejected'],
            'notes'       => ['required', 'string'],
            'proof_image' => ['nullable', 'image', 'mimes:jpeg,png,webp,jpg', 'max:5120'],
        ], [
            'status.required' => 'Silakan pilih status penanganan.',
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
            'officer_id'  => $officer->id,
            'status'      => $validated['status'],
            'notes'       => $validated['notes'],
            'proof_image' => $proofUrl,
        ]);

        return redirect()->route('officer.index', ['tab' => $validated['status']])
            ->with('success', 'Status pengaduan berhasil diperbarui dan dicatat dalam log audit resmi.');
    }
}
