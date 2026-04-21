<?php

namespace App\Http\Controllers\Lumos;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\Lumos\LumosClass;
use App\Models\Student;

class LumosDashboardController extends Controller
{
    /**
     * Display the dashboard.
     */
    public function index()
    {
        $user = Auth::guard('lumos')->user();
        
        if ($user->isAdmin()) {
            // Admin sees all classes and students
            $classes = LumosClass::with(['teachers', 'students'])->paginate(10);
            $students = Student::paginate(10);
            return view('lumos.dashboard', compact('classes', 'students'));
        } elseif ($user->isTeacher()) {
            // Teacher sees only their classes and students
            $classes = $user->classes()->with(['students'])->get();
            
            // Get all unique students from teacher's classes
            $students = collect();
            foreach ($classes as $class) {
                $students = $students->merge($class->students);
            }
            $students = $students->unique('id')->values();
            
            return view('lumos.dashboard', compact('classes', 'students'));
        }
        
        return redirect()->route('lumos.login');
    }
}

