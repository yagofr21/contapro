<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('banks', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->boolean('is_system')->default(false);
            $table->dropUnique(['code']);
            $table->unique(['user_id', 'code']);
        });

        $catalog = ['nubank' => 'Nubank', 'itau' => 'Itau', 'bradesco' => 'Bradesco', 'santander' => 'Santander', 'banco_do_brasil' => 'Banco do Brasil', 'caixa' => 'Caixa', 'inter' => 'Inter', 'c6' => 'C6 Bank', 'xp' => 'XP Investimentos', 'mercado_pago' => 'Mercado Pago', 'picpay' => 'PicPay', 'btg' => 'BTG Pactual'];
        foreach (DB::table('banks')->get() as $bank) {
            if (($catalog[$bank->code] ?? null) === $bank->label) {
                DB::table('banks')->where('id', $bank->id)->update(['is_system' => true]);

                continue;
            }

            $owners = DB::table('financial_accounts')->where('bank', $bank->code)->distinct()->pluck('user_id');
            foreach ($owners as $index => $ownerId) {
                if ($index === 0) {
                    DB::table('banks')->where('id', $bank->id)->update(['user_id' => $ownerId]);
                } else {
                    $copy = (array) $bank;
                    unset($copy['id']);
                    DB::table('banks')->insert([...$copy, 'user_id' => $ownerId]);
                }
            }
        }

        $unassigned = DB::table('banks')->whereNull('user_id')->where('is_system', false)->pluck('id')->all();
        if ($unassigned !== []) {
            Log::warning('Bancos antigos sem proprietário: use php artisan banks:assign-owner para revisar e atribuir.', ['bank_ids' => $unassigned]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('banks')->select('code')->groupBy('code')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('A reversão exige códigos de banco únicos. Nenhum registro foi removido; revise os bancos antes de reverter.');
        }
        Schema::table('banks', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'code']);
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('is_system');
            $table->unique('code');
        });
    }
};
