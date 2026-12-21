<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom tanda tangan digital Petugas Survei (Surveyor) pada Form Hasil Survei.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surveys', function (Blueprint $table) {
            if (! Schema::hasColumn('surveys', 'surveyor_signature_path')) {
                $table->string('surveyor_signature_path')->nullable()->after('signed_at');
            }
            if (! Schema::hasColumn('surveys', 'surveyor_signed_at')) {
                $table->timestamp('surveyor_signed_at')->nullable()->after('surveyor_signature_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('surveys', function (Blueprint $table) {
            $drop = array_values(array_filter([
                Schema::hasColumn('surveys', 'surveyor_signature_path') ? 'surveyor_signature_path' : null,
                Schema::hasColumn('surveys', 'surveyor_signed_at') ? 'surveyor_signed_at' : null,
            ]));

            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
