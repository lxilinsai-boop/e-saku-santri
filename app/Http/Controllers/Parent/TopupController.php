<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Transaction;
use App\Services\Payment\PaymentManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TopupController extends Controller
{
    public function create(Request $request): View
    {
        $user = Auth::user();
        $students = Student::where('parent_id', $user->id)->get();
        $selectedStudentId = $request->query('student_id', $students->first()?->id);

        $gatewayDriver = config('services.payment.driver', env('PAYMENT_GATEWAY_DRIVER', 'mock'));

        return view('parent.topup.create', compact('students', 'selectedStudentId', 'gatewayDriver'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'amount' => ['required', 'integer', 'min:10000', 'max:5000000'],
            'method' => ['required', 'in:QRIS,Transfer,Manual Transfer'],
        ], [
            'student_id.required' => 'Pilih santri terlebih dahulu.',
            'amount.required' => 'Nominal isi saldo wajib diisi.',
            'amount.integer' => 'Nominal harus berupa angka bulat.',
            'amount.min' => 'Nominal minimal pengiriman adalah Rp 10.000.',
            'amount.max' => 'Nominal maksimal pengiriman adalah Rp 5.000.000.',
            'method.required' => 'Pilih metode pembayaran.',
        ]);

        $student = Student::where('id', $validated['student_id'])
            ->where('parent_id', $user->id)
            ->first();

        if (!$student) {
            abort(403, 'Akses ditolak. Santri ini bukan merupakan anak terdaftar Anda.');
        }

        $gatewayDriver = config('services.payment.driver', env('PAYMENT_GATEWAY_DRIVER', 'mock'));
        $actualMethod = ($gatewayDriver === 'manual') ? 'Manual Transfer' : $validated['method'];

        $transaction = DB::transaction(function () use ($student, $user, $validated, $actualMethod) {
            $ref = Transaction::generateRef();

            $trx = Transaction::create([
                'ref' => $ref,
                'student_id' => $student->id,
                'user_id' => $user->id,
                'type' => 'topup',
                'amount' => $validated['amount'],
                'balance_after' => $student->balance, // balance unchanged until payment success
                'method' => $actualMethod,
                'status' => 'pending',
                'note' => 'Isi Saldo (Top-Up) via Website',
            ]);

            // Create payment request via Gateway Interface
            $gateway = PaymentManager::make();
            $gateway->createPayment($trx, $actualMethod);

            return $trx;
        });

        return redirect()->route('parent.topup.show', $transaction->ref)
            ->with('success', 'Instruksi pembayaran berhasil dibuat! Silakan selesaikan pembayaran.');
    }

    public function show(string $ref): View
    {
        $user = Auth::user();

        $transaction = Transaction::where('ref', $ref)
            ->with(['student', 'payment'])
            ->firstOrFail();

        if ($transaction->student->parent_id !== $user->id) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin melihat transaksi santri ini.');
        }

        $gatewayDriver = config('services.payment.driver', env('PAYMENT_GATEWAY_DRIVER', 'mock'));

        return view('parent.topup.show', compact('transaction', 'gatewayDriver'));
    }

    public function uploadProof(Request $request, string $ref): RedirectResponse
    {
        $user = Auth::user();

        $transaction = Transaction::where('ref', $ref)->firstOrFail();

        if ($transaction->student->parent_id !== $user->id) {
            abort(403, 'Akses ditolak.');
        }

        $request->validate([
            'proof_image' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ], [
            'proof_image.required' => 'File bukti transfer wajib diunggah.',
            'proof_image.image' => 'File harus berupa gambar.',
            'proof_image.max' => 'Ukuran maksimal file gambar adalah 5MB.',
        ]);

        if ($request->hasFile('proof_image')) {
            $file = $request->file('proof_image');
            if (isset($_ENV['VERCEL']) || getenv('VERCEL')) {
                $mime = $file->getMimeType() ?: 'image/jpeg';
                $base64 = base64_encode(file_get_contents($file->getRealPath()));
                $transaction->proof_image = 'data:' . $mime . ';base64,' . $base64;
            } else {
                $path = $file->store('proofs', 'public');
                $transaction->proof_image = $path;
            }
            $transaction->save();
        }

        return redirect()->route('parent.topup.show', $transaction->ref)
            ->with('success', 'Bukti transfer berhasil diunggah! Mohon menunggu verifikasi dari Admin Pesantren.');
    }
}
