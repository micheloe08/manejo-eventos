<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Las personas importadas del archivo histórico quedaron con un "aviso de privacidad aceptado" que no dieron
 * en este sistema. Se reclasifican como registro histórico. El canal "import" solo lo usa el importador.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('consent_logs')->where('channel', 'import')->where('type', 'privacy')->update(['type' => 'historical']);
    }

    public function down(): void
    {
        DB::table('consent_logs')->where('channel', 'import')->where('type', 'historical')->update(['type' => 'privacy']);
    }
};
