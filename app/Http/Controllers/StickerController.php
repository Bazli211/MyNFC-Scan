<?php

namespace App\Http\Controllers;

use App\Sticker;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;

class StickerController extends Controller
{
    public function index(Request $request)
    {
        $stickers = Sticker::where('student_matricNumber', $request->user()->matric_number)
            ->orderBy('id')
            ->get();

        return view('stickers.index', compact('stickers'));
    }

    public function create()
    {
        return view('stickers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'requested_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        retry(
            3,
            fn () => Sticker::create([
                'unique_id' => Sticker::generateNextUniqueId(),
                'student_matricNumber' => $request->user()->matric_number,
                'requested_date' => $validated['requested_date'],
                'status_sticker' => 'requested',
            ]),
            0,
            fn ($exception) => $exception instanceof UniqueConstraintViolationException,
        );

        return redirect()->route('stickers.index')->with('success', 'Sticker requested successfully!');
    }

    public function policeIndex(Request $request)
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:255']]);
        $search = $filters['search'] ?? null;
        $stickers = Sticker::query()
            ->when($search !== null, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('student_matricNumber', 'like', "%{$search}%")
                        ->orWhere('unique_id', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('police.stickers.index', compact('stickers'));
    }

    public function show($id)
    {
        $sticker = Sticker::findOrFail($id);

        return view('police.stickers.show', compact('sticker'));
    }

    public function approve($uniqueId)
    {
        return $this->resolveRequest($uniqueId, [
            'status_sticker' => Sticker::STATUS_APPROVED,
            'accepted_date' => today(),
            'expired_date' => today()->addYear(),
        ], 'Sticker approved successfully.');
    }

    public function reject($uniqueId)
    {
        return $this->resolveRequest($uniqueId, [
            'status_sticker' => Sticker::STATUS_REJECTED,
        ], 'Sticker rejected successfully.');
    }

    public function renew(Request $request, $uniqueId)
    {
        $sticker = Sticker::where('unique_id', $uniqueId)
            ->where('student_matricNumber', $request->user()->matric_number)
            ->firstOrFail();

        if ($sticker->status_sticker !== Sticker::STATUS_APPROVED || !$sticker->expired_date?->lt(today())) {
            return redirect()->route('stickers.index')->with('error', 'This sticker is not eligible for renewal yet.');
        }

        return view('stickers.create', compact('sticker'));
    }

    public function verifyForWriting(Request $request)
    {
        $validated = $request->validate(['sticker_id' => ['required', 'string', 'max:50']]);
        $sticker = Sticker::where('unique_id', $validated['sticker_id'])
            ->where('status_sticker', Sticker::STATUS_APPROVED)
            ->first(['unique_id']);

        if (!$sticker) {
            return response()->json(['message' => 'Approved sticker not found.'], 404);
        }

        return response()->json(['sticker_id' => $sticker->unique_id]);
    }

    private function resolveRequest(string $uniqueId, array $attributes, string $message)
    {
        $updated = Sticker::where('unique_id', $uniqueId)
            ->whereIn('status_sticker', ['requested', 'pending'])
            ->update($attributes);

        if (!$updated) {
            return redirect()->back()->with('error', 'This sticker request has already been resolved or could not be found.');
        }

        return redirect()->route('police.stickers.index')->with('success', $message);
    }
}
