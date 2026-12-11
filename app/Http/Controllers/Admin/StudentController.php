<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $query = Student::with(['parent', 'transactions']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('nis', 'like', "%{$search}%")
                  ->orWhere('room', 'like', "%{$search}%");
            });
        }

        $students = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.students.index', compact('students'));
    }

    public function create(): View
    {
        $parents = User::where('role', 'parent')->orderBy('name')->get();
        return view('admin.students.create', compact('parents'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'parent_id' => ['required', 'exists:users,id'],
            'name' => ['required', 'string', 'max:255'],
            'nis' => ['required', 'string', 'max:50', 'unique:students,nis'],
            'room' => ['required', 'string', 'max:100'],
            'initial_balance' => ['nullable', 'integer', 'min:0'],
        ], [
            'parent_id.required' => 'Wali santri wajib dipilih.',
            'name.required' => 'Nama santri wajib diisi.',
            'nis.required' => 'NIS santri wajib diisi.',
            'nis.unique' => 'NIS ini sudah digunakan oleh santri lain.',
            'room.required' => 'Asrama/Kamar santri wajib diisi.',
        ]);

        $student = Student::create([
            'parent_id' => $validated['parent_id'],
            'name' => $validated['name'],
            'nis' => $validated['nis'],
            'room' => $validated['room'],
            'balance' => $validated['initial_balance'] ?? 0,
        ]);

        return redirect()->route('admin.students.index')
            ->with('success', "Santri {$student->name} (NIS: {$student->nis}) berhasil ditambahkan.");
    }

    public function edit(Student $student): View
    {
        $parents = User::where('role', 'parent')->orderBy('name')->get();
        return view('admin.students.edit', compact('student', 'parents'));
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'parent_id' => ['required', 'exists:users,id'],
            'name' => ['required', 'string', 'max:255'],
            'nis' => ['required', 'string', 'max:50', 'unique:students,nis,' . $student->id],
            'room' => ['required', 'string', 'max:100'],
        ], [
            'parent_id.required' => 'Wali santri wajib dipilih.',
            'name.required' => 'Nama santri wajib diisi.',
            'nis.required' => 'NIS santri wajib diisi.',
            'nis.unique' => 'NIS ini sudah terdaftar untuk santri lain.',
            'room.required' => 'Asrama/Kamar santri wajib diisi.',
        ]);

        $student->update($validated);

        return redirect()->route('admin.students.index')
            ->with('success', "Data santri {$student->name} berhasil diperbarui.");
    }

    public function destroy(Student $student): RedirectResponse
    {
        $name = $student->name;
        $student->delete();

        return redirect()->route('admin.students.index')
            ->with('success', "Data santri {$name} telah dihapus.");
    }
}
