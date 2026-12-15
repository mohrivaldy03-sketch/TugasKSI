<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Report;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $stats = [
            'total'       => Report::count(),
            'pending'     => Report::where('status', 'pending')->count(),
            'in_progress' => Report::where('status', 'in_progress')->count(),
            'resolved'    => Report::where('status', 'resolved')->count(),
        ];

        $resolvedPercent = $stats['total'] > 0 ? round(($stats['resolved'] / $stats['total']) * 100) : 0;

        $categories = Category::orderBy('name', 'asc')->get();

        $query = Report::with(['category', 'user']);

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('ticket_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('kategori')) {
            $catSlug = $request->input('kategori');
            $query->whereHas('category', function ($q) use ($catSlug) {
                $q->where('slug', $catSlug);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $reports = $query->orderBy('created_at', 'desc')->get();

        $mapPoints = [];
        foreach ($reports as $r) {
            if ($r->latitude && $r->longitude) {
                $meta = $r->getStatusMeta();
                $mapPoints[] = [
                    'id'           => $r->id,
                    'ticket'       => $r->ticket_number,
                    'title'        => $r->title,
                    'category'     => $r->category->name ?? 'Umum',
                    'address'      => $r->address,
                    'status'       => $r->status,
                    'status_label' => $meta['label'],
                    'lat'          => (float)$r->latitude,
                    'lng'          => (float)$r->longitude,
                    'url'          => route('reports.show', $r->ticket_number),
                ];
            }
        }

        return view('home', compact('stats', 'resolvedPercent', 'categories', 'reports', 'mapPoints'));
    }
}
