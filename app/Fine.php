<?php

namespace App;

use App\Casts\LegacyJsonList;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Fine extends Model
{
    protected $fillable = [
        'student_matricNum',
        'sticker_id',
        'fine_date',
        'location',
        'fine_time',
        'comment',
        'kesalahan',
        'vehiclePlateNum',
        'vehicle_type',
        'vehicle_brand',
        'session',
        'nama_pelajar',
        'kod_program',
        'fakulti',
        'kolej',
        'student_status',
        'di_kunci_di_saman',
        'dikompaun',
        'compounded_expiration',
    ];

    protected $casts = [
        'kesalahan' => LegacyJsonList::class,
        'fine_date' => 'date',
        'compounded_expiration' => 'date',
    ];

    protected function fineTime(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value === null ? null : Carbon::parse($value),
            set: fn ($value) => $value === null ? null : Carbon::parse($value)->format('H:i:s'),
        );
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_matricNum', 'matric_number');
    }

    public function sticker()
    {
        return $this->belongsTo(Sticker::class, 'sticker_id', 'unique_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'student_matricNum', 'student_matricNumber');
    }
}
