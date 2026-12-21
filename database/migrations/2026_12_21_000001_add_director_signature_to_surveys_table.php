<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom tanda tangan digital Direktur pada Surat Perintah Survei (SPS).
 * Bersifat opsional & kompatibel dengan data survei yang sudah ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surveys', function (Blueprint $table) {
            if (! Schema::hasColumn('surveys', 'director_signature_path')) {
                $table->string('director_signature_path')->nullable()->after('approved_at');
            }
            if (! Schema::hasColumn('surveys', 'director_signed_at')) {
                $table->timestamp('director_signed_at')->nullable()->after('director_signature_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('surveys', function (Blueprint $table) {
            $drop = array_values(array_filter([
                Schema::hasColumn('surveys', 'director_signature_path') ? 'director_signature_path' : null,
                Schema::hasColumn('surveys', 'director_signed_at') ? 'director_signed_at' : null,
            ]));

            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
