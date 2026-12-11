<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Transaction;
use App\Services\WhatsApp\WhatsAppManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $students = Student::where('parent_id', $user->id)->get();
        $studentIds = $students->pluck('id')->toArray();

        $query = Transaction::whereIn('student_id', $studentIds)
            ->with(['student', 'user', 'payment']);

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $transactions = $query->latest()->paginate(15)->withQueryString();

        return view('parent.transactions.index', compact('transactions', 'students'));
    }

    public function receipt(string $ref): View
    {
        $user = Auth::user();

        $transaction = Transaction::where('ref', $ref)
            ->with(['student', 'user', 'payment'])
            ->firstOrFail();

        if ($transaction->student->parent_id !== $user->id && !$user->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $waData = WhatsAppManager::make()->sendWithdrawalReceipt($transaction);

        return view('parent.transactions.receipt', compact('transaction', 'waData'));
    }
}
