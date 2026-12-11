<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Student;
use App\Models\Transaction;
use App\Services\WhatsApp\WhatsAppManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WithdrawalController extends Controller
{
    public function create(Request $request): View
    {
        $students = Student::orderBy('name')->get();
        $selectedStudentId = $request->query('student_id', $students->first()?->id);

        $selectedStudent = $selectedStudentId ? Student::find($selectedStudentId) : null;

        return view('admin.withdrawals.create', compact('students', 'selectedStudentId', 'selectedStudent'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'amount' => ['required', 'integer', 'min:1000'],
            'note' => ['required', 'string', 'max:255'],
            'method' => ['required', 'string', 'in:Tunai,Transfer'],
        ], [
            'student_id.required' => 'Pilih santri yang meminta uang.',
            'amount.required' => 'Jumlah nominal pengeluaran wajib diisi.',
            'amount.integer' => 'Nominal harus berupa angka bulat.',
            'amount.min' => 'Nominal minimal pengeluaran uang santri adalah Rp 1.000.',
            'note.required' => 'Keperluan pengeluaran uang wajib diisi (contoh: Beli Buku, Jajan, Potong Rambut).',
        ]);

        $admin = Auth::user();

        try {
            $transaction = DB::transaction(function () use ($validated, $admin) {
                // Lock student row for update to prevent concurrent race conditions
                $student = Student::where('id', $validated['student_id'])->lockForUpdate()->firstOrFail();

                $amount = (int) $validated['amount'];

                // Business Rule Check: Saldo tidak boleh minus!
                if ($student->balance < $amount) {
                    $formattedCurrent = 'Rp ' . number_format($student->balance, 0, ',', '.');
                    $formattedRequested = 'Rp ' . number_format($amount, 0, ',', '.');
                    throw new \InvalidArgumentException("Saldo santri {$student->name} tidak mencukupi. Saldo saat ini: {$formattedCurrent}, nominal yang diminta: {$formattedRequested}.");
                }

                // Deduct balance
                $student->balance -= $amount;
                $student->save();

                $ref = Transaction::generateRef();

                // Create transaction record
                $trx = Transaction::create([
                    'ref' => $ref,
                    'student_id' => $student->id,
                    'user_id' => $admin->id, // Record admin actor
                    'type' => 'withdraw',
                    'amount' => $amount,
                    'balance_after' => $student->balance,
                    'method' => $validated['method'],
                    'status' => 'success',
                    'note' => $validated['note'],
                ]);

                // Create in-app notification for Parent (if linked)
                if ($student->parent_id) {
                    Notification::create([
                        'user_id' => $student->parent_id,
                        'title' => 'Uang Santri Dikeluarkan',
                        'body' => "Uang santri {$student->name} sebesar Rp " . number_format($amount, 0, ',', '.') . " telah dikeluarkan oleh Admin Pesantren ({$admin->name}) untuk keperluan: {$validated['note']}. Sisa saldo: Rp " . number_format($student->balance, 0, ',', '.'),
                        'transaction_id' => $trx->id,
                    ]);
                }

                return $trx;
            });

            return redirect()->route('admin.transactions.receipt', $transaction->ref)
                ->with('success', "Pengeluaran uang santri berhasil diproses! Bukti transaksi telah diterbitkan.");

        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['error' => 'Gagal memproses transaksi: ' . $e->getMessage()]);
        }
    }
}
