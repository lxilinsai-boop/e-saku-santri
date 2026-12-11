<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Transaction;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalBalance = Student::sum('balance');
        $totalStudents = Student::count();

        $todayTopup = Transaction::where('type', 'topup')
            ->where('status', 'success')
            ->whereDate('created_at', today())
            ->sum('amount');

        $todayWithdraw = Transaction::where('type', 'withdraw')
            ->where('status', 'success')
            ->whereDate('created_at', today())
            ->sum('amount');

        $pendingManualPayments = Transaction::where('method', 'Manual Transfer')
            ->where('status', 'pending')
            ->count();

        $recentTransactions = Transaction::with(['student', 'user'])
            ->latest()
            ->take(10)
            ->get();

        $students = Student::with('parent')
            ->orderBy('name')
            ->take(10)
            ->get();

        return view('admin.dashboard', compact(
            'totalBalance',
            'totalStudents',
            'todayTopup',
            'todayWithdraw',
            'pendingManualPayments',
            'recentTransactions',
            'students'
        ));
    }
}
