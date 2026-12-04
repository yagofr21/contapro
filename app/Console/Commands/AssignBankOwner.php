<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Modules\Finance\Models\Bank;
use Illuminate\Console\Command;

class AssignBankOwner extends Command
{
    protected $signature = 'banks:assign-owner {bank? : ID do banco antigo} {user? : ID ou e-mail do proprietário}';

    protected $description = 'Lista bancos antigos sem proprietário ou atribui um deles ao usuário informado';

    public function handle(): int
    {
        $unassigned = Bank::query()->whereNull('user_id')->where('is_system', false);
        if ($this->argument('bank') === null && $this->argument('user') === null) {
            $this->table(['ID', 'Código', 'Banco'], $unassigned->get(['id', 'code', 'label'])->toArray());

            return self::SUCCESS;
        }

        $bank = (clone $unassigned)->find($this->argument('bank'));
        $identifier = (string) $this->argument('user');
        $user = ctype_digit($identifier) ? User::query()->find($identifier) : User::query()->where('email', $identifier)->first();
        if ($bank === null || $user === null) {
            $this->error('Informe o ID de um banco sem proprietário e o ID ou e-mail de um usuário existente.');

            return self::FAILURE;
        }
        if (Bank::query()->where('user_id', $user->id)->where('code', $bank->code)->exists()) {
            $this->error('Este usuário já possui um banco com o mesmo código. Nenhum registro foi alterado.');

            return self::FAILURE;
        }
        $bank->update(['user_id' => $user->id]);
        $this->info('Proprietário atribuído. O banco agora está disponível apenas para esse usuário.');

        return self::SUCCESS;
    }
}
