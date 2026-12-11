<?php

namespace Database\Seeders;

use App\Models\Notification;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Admin Account
        $admin = User::create([
            'name' => 'Admin Pesantren E-Saku',
            'email' => 'admin@pesantren.id',
            'phone' => '081299990000',
            'role' => 'admin',
            'password' => Hash::make('password123'),
        ]);

        // 2. Create Sample Parent 1 (as required)
        $parent1 = User::create([
            'name' => 'H. Ahmad Subandi',
            'email' => 'parent@gmail.com',
            'phone' => '081234567890',
            'role' => 'parent',
            'password' => Hash::make('password123'),
        ]);

        // 3. Create Sample Parent 2 (demonstrate multiple children/parents)
        $parent2 = User::create([
            'name' => 'Hj. Siti Rahmawati',
            'email' => 'siti.rahma@gmail.com',
            'phone' => '085712345678',
            'role' => 'parent',
            'password' => Hash::make('password123'),
        ]);

        // 4. Create Sample Students
        $student1 = Student::create([
            'parent_id' => $parent1->id,
            'name' => 'Ahmad Zaki',
            'nis' => '2026001',
            'room' => 'Kamar Al-Ghazali 03',
            'balance' => 250000,
        ]);

        $student2 = Student::create([
            'parent_id' => $parent1->id,
            'name' => 'Fatimah Az-Zahra',
            'nis' => '2026002',
            'room' => 'Kamar Khadijah 01',
            'balance' => 180000,
        ]);

        $student3 = Student::create([
            'parent_id' => $parent2->id,
            'name' => 'Muhammad Rayhan',
            'nis' => '2026003',
            'room' => 'Kamar Abu Bakar 05',
            'balance' => 500000,
        ]);

        // 5. Create Initial Seed Transactions
        // Initial Top-Up for Ahmad Zaki
        $trx1Ref = 'TRX-' . date('Ymd') . '-001001';
        $trx1 = Transaction::create([
            'ref' => $trx1Ref,
            'student_id' => $student1->id,
            'user_id' => $parent1->id,
            'type' => 'topup',
            'amount' => 300000,
            'balance_after' => 300000,
            'method' => 'QRIS',
            'status' => 'success',
            'note' => 'Isi Saldo Awal Bulanan',
            'created_at' => now()->subDays(2),
        ]);

        Payment::create([
            'transaction_id' => $trx1->id,
            'provider' => 'mock',
            'provider_ref' => 'MOCK-INIT-001',
            'amount' => 300000,
            'status' => 'success',
            'payment_code' => '00020101021126580014ID.LINKAJA.WWW011893600911000000000002152026092412345653033605802ID5917Pesantren E-Saku6007BANDUNG61054011562070703A016304',
            'paid_at' => now()->subDays(2),
        ]);

        // Initial Withdrawal for Ahmad Zaki
        $trx2Ref = 'TRX-' . date('Ymd') . '-001002';
        $trx2 = Transaction::create([
            'ref' => $trx2Ref,
            'student_id' => $student1->id,
            'user_id' => $admin->id,
            'type' => 'withdraw',
            'amount' => 50000,
            'balance_after' => 250000,
            'method' => 'Tunai',
            'status' => 'success',
            'note' => 'Beli Kitab & Alat Tulis TPA',
            'created_at' => now()->subDay(),
        ]);

        Notification::create([
            'user_id' => $parent1->id,
            'title' => 'Uang Santri Dikeluarkan',
            'body' => "Uang santri Ahmad Zaki sebesar Rp 50.000 telah dikeluarkan oleh Admin Pesantren untuk keperluan: Beli Kitab & Alat Tulis TPA.",
            'transaction_id' => $trx2->id,
            'created_at' => now()->subDay(),
        ]);

        Notification::create([
            'user_id' => $parent1->id,
            'title' => 'Uang Masuk Berhasil',
            'body' => "Top up sebesar Rp 300.000 untuk santri Ahmad Zaki telah berhasil dikonfirmasi.",
            'transaction_id' => $trx1->id,
            'read_at' => now()->subDay(),
            'created_at' => now()->subDays(2),
        ]);
    }
}
