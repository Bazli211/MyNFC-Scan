<?php

namespace App\Http\Controllers;

use App\Fine;
use App\FineStatus;
use App\Sticker;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FineController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:255']]);
        $search = $filters['search'] ?? null;
        $fines = Fine::query()
            ->when($search !== null, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('student_matricNum', 'like', "%{$search}%")
                        ->orWhere('fine_date', 'like', "%{$search}%")
                        ->orWhere('kesalahan', 'like', "%{$search}%");
                });
            })
            ->get();

        return view('fines.index', compact('fines'));
    }

    public function create(Request $request)
    {
        $validated = $request->validate([
            'student_matricNum' => ['nullable', 'string', 'max:255'],
            'sticker_id' => ['required', 'string', 'max:50'],
        ]);

        $sticker = $this->findSticker($validated, approvedOnly: true);
        abort_unless($sticker && $sticker->user && $sticker->vehicle, 404);

        $fine = new Fine([
            'student_matricNum' => $sticker->student_matricNumber,
            'sticker_id' => $sticker->unique_id,
            'fine_date' => now()->toDateString(),
            'fine_time' => now()->format('H:i'),
        ]);
        $fine->setRelations(['student' => $sticker->user, 'vehicle' => $sticker->vehicle]);

        return view('fines.create', compact('fine'));
    }

    public function manual()
    {
        return view('fines.manual');
    }

    public function store(Request $request)
    {
        $details = $this->validateDetails($request);

        DB::transaction(function () use ($details) {
            $sticker = $this->findSticker($details);
            $this->requireMatchingSticker($sticker);
            $student = $this->lockStudent($sticker->student_matricNumber);
            $vehicle = $sticker->vehicle;
            $details['student_matricNum'] = $student->matric_number;
            $details['sticker_id'] = $sticker->unique_id;
            $details['nama_pelajar'] = $student->name;
            $details['kod_program'] = $student->kod_program ?? $details['kod_program'] ?? null;
            $details['fakulti'] = $student->fakulti ?? $details['fakulti'] ?? null;
            $details['kolej'] = $student->kolej ?? $details['kolej'] ?? null;
            $details['student_status'] = $student->student_status ?? $details['student_status'] ?? null;

            if ($vehicle) {
                $details['vehiclePlateNum'] = $vehicle->vehiclePlateNum;
                $details['vehicle_type'] = $vehicle->vehicle_type;
                $details['vehicle_brand'] = $vehicle->vehicle_brand;
            }

            Fine::create($details);
            FineStatus::syncForStudent($student->matric_number, 'Fined');
        }, 3);

        return redirect()->route('fines.index')->with('success', 'Fine recorded successfully.');
    }

    public function show(Fine $fine)
    {
        return view('fines.show', compact('fine'));
    }

    public function edit(Fine $fine)
    {
        $fine->load(['vehicle', 'student']);

        return view('fines.edit', compact('fine'));
    }

    public function update(Request $request, Fine $fine)
    {
        $details = $this->validateDetails($request, editing: true);

        if ($details['student_matricNum'] !== $fine->student_matricNum || $details['sticker_id'] !== $fine->sticker_id) {
            throw ValidationException::withMessages([
                'sticker_id' => 'The student and sticker cannot be changed on an existing fine.',
            ]);
        }

        DB::transaction(function () use ($details, $fine) {
            $this->requireMatchingSticker($this->findSticker($details));
            $student = $this->lockStudent($fine->student_matricNum);
            $record = Fine::findOrFail($fine->getKey());
            unset($details['student_matricNum'], $details['sticker_id']);
            $record->update($details);

            FineStatus::syncForStudent($student->matric_number);
        }, 3);

        return redirect()->route('fines.index')->with('success', 'Fine updated successfully.');
    }

    public function destroy(Fine $fine)
    {
        DB::transaction(function () use ($fine) {
            $student = $this->lockStudent($fine->student_matricNum);
            $record = Fine::findOrFail($fine->getKey());
            $isLatest = !Fine::where('student_matricNum', $student->matric_number)
                ->where('id', '>', $record->getKey())
                ->exists();

            $status = $isLatest
                ? 'Fined'
                : FineStatus::where('student_matricNumber', $student->matric_number)
                    ->latest('id')
                    ->value('fine_status');

            $record->delete();
            FineStatus::syncForStudent($student->matric_number, $status);
        }, 3);

        return redirect()->route('fines.index')->with('success', 'Fine deleted successfully.');
    }

    public function scan(Request $request)
    {
        $validated = $request->validate([
            'student_matricNum' => ['nullable', 'string', 'max:255'],
            'sticker_id' => ['required', 'string', 'max:50'],
        ]);

        $sticker = $this->findSticker($validated, approvedOnly: true);
        if (!$sticker || !$sticker->user) {
            return response()->json([
                'success' => false,
                'message' => 'Approved sticker not found.',
            ], 404);
        }

        $vehicle = $sticker->vehicle;
        if (!$vehicle) {
            return response()->json([
                'success' => false,
                'message' => 'Vehicle not registered for this sticker.',
            ], 404);
        }

        $roadTaxDate = $vehicle->roadtax_date;
        $stickerDate = $sticker->expired_date;
        $messages = [];
        $today = today()->toDateString();

        if ($roadTaxDate && $roadTaxDate->toDateString() < $today) {
            $messages[] = "The road tax date ({$roadTaxDate->format('d-m-Y')}) has expired.";
        }

        if ($stickerDate && $stickerDate->toDateString() < $today) {
            $messages[] = "The sticker validity date ({$stickerDate->format('d-m-Y')}) has expired.";
        }

        return response()->json([
            'success' => true,
            'fine_required' => true,
            'message' => implode(' ', $messages),
            'data' => [
                'student_matricNum' => $sticker->user->matric_number,
                'sticker_id' => $sticker->unique_id,
                'roadtax_date' => $roadTaxDate?->format('d-m-Y'),
                'expired_date' => $stickerDate?->format('d-m-Y'),
            ],
        ]);
    }

    private function findSticker(array $identifiers, bool $approvedOnly = false): ?Sticker
    {
        $matricNumber = $identifiers['student_matricNum'] ?? null;

        return Sticker::query()
            ->with(['user', 'vehicle'])
            ->where('unique_id', $identifiers['sticker_id'])
            ->when($matricNumber !== null, fn ($query) => $query->where('student_matricNumber', $matricNumber))
            ->when($approvedOnly, fn ($query) => $query->where('status_sticker', Sticker::STATUS_APPROVED))
            ->first();
    }

    private function requireMatchingSticker(?Sticker $sticker): void
    {
        if (!$sticker || !$sticker->user) {
            throw ValidationException::withMessages([
                'sticker_id' => 'The sticker must belong to the selected student.',
            ]);
        }
    }

    private function lockStudent(string $matricNumber): User
    {
        return User::where('matric_number', $matricNumber)->lockForUpdate()->firstOrFail();
    }

    private function validateDetails(Request $request, bool $editing = false): array
    {
        $rules = [
            'student_matricNum' => ['required', 'string', 'max:255'],
            'sticker_id' => ['required', 'string', 'max:50'],
            'location' => ['required', 'string', 'max:255'],
            'comment' => ['nullable', 'string', 'max:255'],
            'kesalahan' => ['required', 'array', 'max:11'],
            'kesalahan.*' => ['required', 'string', 'max:255'],
            'session' => ['nullable', 'string', 'max:50'],
            'di_kunci_di_saman' => ['required', 'string', 'max:50'],
            'dikompaun' => ['required', 'string', 'max:50'],
            'compounded_expiration' => ['nullable', 'date_format:Y-m-d'],
        ];

        if (!$editing) {
            $rules += [
                'fine_date' => ['required', 'date_format:Y-m-d'],
                'fine_time' => ['required', 'date_format:H:i'],
                'vehiclePlateNum' => ['nullable', 'string', 'max:50'],
                'vehicle_type' => ['nullable', 'in:motorcycle,car'],
                'vehicle_brand' => ['nullable', 'string', 'max:100'],
                'nama_pelajar' => ['nullable', 'string', 'max:255'],
                'kod_program' => ['nullable', 'string', 'max:255'],
                'fakulti' => ['nullable', 'string', 'max:255'],
                'kolej' => ['nullable', 'string', 'max:255'],
                'student_status' => ['nullable', 'string', 'max:255'],
            ];
        }

        return $request->validate($rules);
    }
}
