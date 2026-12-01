<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cutis', function (Blueprint $table) {
            $table->string('site', 100)->nullable()->after('user_id');
            $table->foreignId('pengganti_id')->nullable()->after('site')->constrained('users')->nullOnDelete();
            $table->string('status_pengganti', 20)->default('pending')->after('pengganti_id'); // pending, approved, rejected
            $table->timestamp('approved_pengganti_at')->nullable()->after('status_pengganti');
        });
    }

    public function down(): void
    {
        Schema::table('cutis', function (Blueprint $table) {
            $table->dropForeign(['pengganti_id']);
            $table->dropColumn(['site', 'pengganti_id', 'status_pengganti', 'approved_pengganti_at']);
        });
    }
};
