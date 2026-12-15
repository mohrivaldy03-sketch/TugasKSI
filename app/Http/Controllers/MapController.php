<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Report;
use Illuminate\Http\Request;

class MapController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::orderBy('name', 'asc')->get();

        $query = Report::with('category')->whereNotNull('latitude')->whereNotNull('longitude');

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

        $points = [];
        foreach ($reports as $r) {
            $meta = $r->getStatusMeta();
            $points[] = [
                'id'           => $r->id,
                'ticket'       => $r->ticket_number,
                'title'        => $r->title,
                'category'     => $r->category->name ?? 'Umum',
                'address'      => $r->address,
                'status'       => $r->status,
                'status_label' => $meta['label'],
                'lat'          => (float)$r->latitude,
                'lng'          => (float)$r->longitude,
                'created_at'   => $r->created_at->translatedFormat('d F Y, H:i') . ' WIB',
                'url'          => route('reports.show', $r->ticket_number),
            ];
        }

        return view('map.index', compact('categories', 'points'));
    }
}
