<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Student;
use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $students = Student::where('parent_id', $user->id)
            ->with(['transactions' => function ($query) {
                $query->latest()->limit(5);
            }])
            ->get();

        $studentIds = $students->pluck('id')->toArray();

        $recentTransactions = Transaction::whereIn('student_id', $studentIds)
            ->with(['student', 'user'])
            ->latest()
            ->take(10)
            ->get();

        $totalBalance = $students->sum('balance');

        $unreadNotifications = Notification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->latest()
            ->take(5)
            ->get();

        return view('parent.dashboard', compact('students', 'recentTransactions', 'totalBalance', 'unreadNotifications'));
    }
}
