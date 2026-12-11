<?php

namespace App\Http\Controllers;

use App\FineStatus;

class FineStatusController extends Controller
{
    public function index()
    {
        $statuses = FineStatus::where('student_matricNumber', auth()->user()->matric_number)->get();

        return view('fine_status.index', compact('statuses'));
    }

    public function show($id)
    {
        $status = FineStatus::with('user')
            ->where('student_matricNumber', auth()->user()->matric_number)
            ->findOrFail($id);

        return view('fine_status.show', compact('status'));
    }
}
