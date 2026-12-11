<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('ref')->unique();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade'); // Actor (Admin or Parent)
            $table->string('type'); // topup or withdraw
            $table->bigInteger('amount');
            $table->bigInteger('balance_after');
            $table->string('method'); // QRIS, Transfer, Tunai, Manual Transfer
            $table->string('status')->default('pending'); // pending, success, failed, expired
            $table->text('note')->nullable();
            $table->longText('proof_image')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
