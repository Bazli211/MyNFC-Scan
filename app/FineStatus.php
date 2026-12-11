<?php

namespace App;

use App\Casts\LegacyJsonList;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class FineStatus extends Model
{
    protected $table = 'fine_status';
    protected $fillable = [
        'student_matricNumber',
        'fine_details',
        'fine_date',
        'fine_time',
        'fine_status',
        'kesalahan',
        'nama_pelajar',
        'kod_program',
        'kolej',
        'fakulti',
    ];

    protected $casts = [
        'fine_details' => LegacyJsonList::class,
        'kesalahan' => LegacyJsonList::class,
    ];

    public static function syncForStudent(string $matricNumber, ?string $status = null): void
    {
        DB::transaction(function () use ($matricNumber, $status) {
            User::where('matric_number', $matricNumber)->lockForUpdate()->first(['id']);
            $latestFine = Fine::where('student_matricNum', $matricNumber)->latest('id')->first();
            $statuses = static::where('student_matricNumber', $matricNumber);

            if (!$latestFine) {
                $statuses->delete();

                return;
            }

            $snapshot = $statuses->latest('id')->first()
                ?? new static(['student_matricNumber' => $matricNumber]);

            $snapshot->fill([
                'fine_details' => $latestFine->kesalahan,
                'fine_date' => $latestFine->fine_date->toDateString(),
                'fine_time' => $latestFine->fine_time?->format('H:i:s'),
                'fine_status' => $status ?? $snapshot->fine_status ?? 'Fined',
                'kesalahan' => $latestFine->kesalahan,
                'nama_pelajar' => $latestFine->nama_pelajar,
                'kod_program' => $latestFine->kod_program,
                'kolej' => $latestFine->kolej,
                'fakulti' => $latestFine->fakulti,
            ])->save();
        }, 3);
    }


    public function fine()
    {
        return $this->belongsTo(Fine::class, 'student_matricNumber', 'student_matricNum');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'student_matricNumber', 'matric_number');
    }
}
