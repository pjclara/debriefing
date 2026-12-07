<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surgeries', function (Blueprint $table) {
            // robotica | conversao_laparoscopia | conversao_laparotomia | cancelada
            $table->string('resultado', 30)->default('robotica')->after('destino');
            $table->text('motivo_resultado')->nullable()->after('resultado');
        });
    }

    public function down(): void
    {
        Schema::table('surgeries', function (Blueprint $table) {
            $table->dropColumn(['resultado', 'motivo_resultado']);
        });
    }
};
