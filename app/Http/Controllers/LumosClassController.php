<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\Lumos\LumosClass;
use App\Models\Lumos\LumosUser;
use App\Models\Student;

class LumosClassController extends Controller
{
    /**
     * Display a listing of classes.
     */
    public function index()
    {
        $classes = LumosClass::with(['teachers', 'students'])->paginate(10);
        return view('lumos.class.home', compact('classes'));
    }

    /**
     * Show the form for creating a new class.
     */
    public function create()
    {
        $teachers = LumosUser::all();
        $students = Student::all();
        return view('lumos.class.create', compact('teachers', 'students'));
    }

    /**
     * Store a newly created class.
     */
    public function store(Request $request)
    {
        try {
            DB::beginTransaction();
            
            $request->validate([
                'name' => 'required|string|max:255',
                'teachers' => 'nullable|array',
                'teachers.*' => 'exists:lumos_users,id',
                'students' => 'nullable|array',
                'students.*' => 'exists:students,id',
            ]);

            $class = LumosClass::create([
                'name' => $request->name,
            ]);

            // Sync teachers
            if ($request->has('teachers') && !empty($request->teachers)) {
                $class->teachers()->sync($request->teachers);
            }

            // Sync students
            if ($request->has('students') && !empty($request->students)) {
                $class->students()->sync($request->students);
            }

            DB::commit();
            session()->flash('success', 'Class created successfully');
            return redirect()->route('lumos.admin.classes.index');
        } catch (\Exception $exception) {
            DB::rollBack();
            Log::error('Message: ' . $exception->getMessage() . ' Line: ' . $exception->getLine());
            session()->flash('error', 'Some problem occurred');
            return redirect()->route('lumos.admin.classes.create');
        }
    }

    /**
     * Show the form for editing the specified class.
     */
    public function edit($id)
    {
        $class = LumosClass::with(['teachers', 'students'])->findOrFail($id);
        $teachers = LumosUser::all();
        $students = Student::all();
        return view('lumos.class.edit', compact('class', 'teachers', 'students'));
    }

    /**
     * Update the specified class.
     */
    public function update(Request $request, $id)
    {
        try {
            DB::beginTransaction();
            
            $request->validate([
                'name' => 'required|string|max:255',
                'teachers' => 'nullable|array',
                'teachers.*' => 'exists:lumos_users,id',
                'students' => 'nullable|array',
                'students.*' => 'exists:students,id',
            ]);

            $class = LumosClass::findOrFail($id);
            $class->update([
                'name' => $request->name,
            ]);

            // Sync teachers
            if ($request->has('teachers')) {
                $class->teachers()->sync($request->teachers ?? []);
            }

            // Sync students
            if ($request->has('students')) {
                $class->students()->sync($request->students ?? []);
            }

            DB::commit();
            session()->flash('success', 'Class updated successfully');
            return redirect()->route('lumos.admin.classes.index');
        } catch (\Exception $exception) {
            DB::rollBack();
            Log::error('Message: ' . $exception->getMessage() . ' Line: ' . $exception->getLine());
            session()->flash('error', 'Some problem occurred');
            return redirect()->route('lumos.admin.classes.edit', $id);
        }
    }

    /**
     * Remove the specified class.
     */
    public function destroy($id)
    {
        try {
            $class = LumosClass::findOrFail($id);
            $class->delete();
            
            session()->flash('success', 'Class deleted successfully');
            return redirect()->route('lumos.admin.classes.index');
        } catch (\Exception $exception) {
            Log::error('Message: ' . $exception->getMessage() . ' Line: ' . $exception->getLine());
            session()->flash('error', 'Some problem occurred');
            return redirect()->route('lumos.admin.classes.index');
        }
    }
}

