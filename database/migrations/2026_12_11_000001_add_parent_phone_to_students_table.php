<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_id')->nullable()->change();
            $table->string('parent_phone', 25)->nullable()->index()->after('parent_id');
        });

        // Backfill parent_phone from linked parents
        $students = DB::table('students')
            ->join('users', 'students.parent_id', '=', 'users.id')
            ->select('students.id', 'users.phone')
            ->whereNotNull('users.phone')
            ->get();

        foreach ($students as $row) {
            $digits = preg_replace('/\D+/', '', (string) $row->phone);
            if ($digits !== '') {
                if (str_starts_with($digits, '62')) {
                    $digits = '0' . substr($digits, 2);
                } elseif (str_starts_with($digits, '8')) {
                    $digits = '0' . $digits;
                }
                DB::table('students')->where('id', $row->id)->update(['parent_phone' => $digits]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('parent_phone');
        });
    }
};
