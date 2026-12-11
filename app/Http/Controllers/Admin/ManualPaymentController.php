<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\Payment\Drivers\ManualPaymentDriver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ManualPaymentController extends Controller
{
    public function index(): View
    {
        $pendingPayments = Transaction::where('method', 'Manual Transfer')
            ->where('status', 'pending')
            ->with(['student', 'user', 'payment'])
            ->latest()
            ->paginate(15);

        return view('admin.manual_payments.index', compact('pendingPayments'));
    }

    public function approve(string $ref): RedirectResponse
    {
        $transaction = Transaction::where('ref', $ref)->firstOrFail();
        $admin = Auth::user();

        $manualDriver = new ManualPaymentDriver();
        $manualDriver->approveManualPayment($transaction, $admin->id);

        return redirect()->route('admin.manual_payments.index')
            ->with('success', "Pembayaran manual untuk santri {$transaction->student->name} sebesar Rp " . number_format($transaction->amount, 0, ',', '.') . " berhasil disetujui!");
    }

    public function reject(Request $request, string $ref): RedirectResponse
    {
        $transaction = Transaction::where('ref', $ref)->firstOrFail();
        $reason = $request->input('reason', '');

        $manualDriver = new ManualPaymentDriver();
        $manualDriver->rejectManualPayment($transaction, $reason);

        return redirect()->route('admin.manual_payments.index')
            ->with('success', "Pengajuan pembayaran manual untuk santri {$transaction->student->name} telah ditolak.");
    }
}
