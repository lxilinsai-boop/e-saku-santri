<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Payment\Drivers\ManualPaymentDriver;
use App\Services\Payment\PaymentManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AllowanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_can_register_and_automatically_get_parent_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Wali Baru',
            'email' => 'walibaru@gmail.com',
            'phone' => '08123456789',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/parent/dashboard');
        $this->assertDatabaseHas('users', [
            'email' => 'walibaru@gmail.com',
            'role' => 'parent',
        ]);
    }

    public function test_parent_cannot_view_another_parents_student(): void
    {
        $parent1 = User::factory()->create(['role' => 'parent']);
        $parent2 = User::factory()->create(['role' => 'parent']);

        $student2 = Student::create([
            'parent_id' => $parent2->id,
            'name' => 'Anak Parent 2',
            'nis' => '999001',
            'room' => 'Kamar B',
            'balance' => 100000,
        ]);

        $trx = Transaction::create([
            'ref' => 'TRX-TEST-001',
            'student_id' => $student2->id,
            'user_id' => $parent2->id,
            'type' => 'topup',
            'amount' => 100000,
            'balance_after' => 100000,
            'method' => 'QRIS',
            'status' => 'success',
        ]);

        // Login as parent1 and try to access student2 receipt
        $response = $this->actingAs($parent1)->get('/parent/transactions/' . $trx->ref . '/receipt');

        $response->assertStatus(403);
    }

    public function test_withdrawal_fails_if_balance_insufficient(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $parent = User::factory()->create(['role' => 'parent']);

        $student = Student::create([
            'parent_id' => $parent->id,
            'name' => 'Santri Saldo Sedikit',
            'nis' => '999002',
            'room' => 'Kamar C',
            'balance' => 20000, // Only 20k balance
        ]);

        // Admin tries to withdraw 50k
        $response = $this->actingAs($admin)->post('/admin/withdrawals', [
            'student_id' => $student->id,
            'amount' => 50000,
            'note' => 'Beli Buku',
            'method' => 'Tunai',
        ]);

        $response->assertSessionHasErrors('amount');
        $this->assertEquals(20000, $student->fresh()->balance); // Balance remains 20k
    }

    public function test_successful_withdrawal_deducts_balance_and_creates_notification(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $parent = User::factory()->create(['role' => 'parent']);

        $student = Student::create([
            'parent_id' => $parent->id,
            'name' => 'Santri Saldo Cukup',
            'nis' => '999003',
            'room' => 'Kamar D',
            'balance' => 100000,
        ]);

        $response = $this->actingAs($admin)->post('/admin/withdrawals', [
            'student_id' => $student->id,
            'amount' => 30000,
            'note' => 'Beli Kitab & Jajan',
            'method' => 'Tunai',
        ]);

        $student->refresh();
        $this->assertEquals(70000, $student->balance);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $parent->id,
            'title' => 'Uang Santri Dikeluarkan',
        ]);
    }

    public function test_webhook_adds_balance_atomically_for_topup(): void
    {
        $parent = User::factory()->create(['role' => 'parent']);
        $student = Student::create([
            'parent_id' => $parent->id,
            'name' => 'Santri Topup',
            'nis' => '999004',
            'room' => 'Kamar E',
            'balance' => 50000,
        ]);

        $trx = Transaction::create([
            'ref' => 'TRX-WEBHOOK-TEST',
            'student_id' => $student->id,
            'user_id' => $parent->id,
            'type' => 'topup',
            'amount' => 100000,
            'balance_after' => 50000,
            'method' => 'QRIS',
            'status' => 'pending',
        ]);

        $response = $this->postJson('/api/webhooks/mock-trigger', [
            'ref' => 'TRX-WEBHOOK-TEST',
        ]);

        $response->assertStatus(200);
        $this->assertEquals(150000, $student->fresh()->balance);
        $this->assertEquals('success', $trx->fresh()->status);
    }
}
