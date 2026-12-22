<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * Création d'un compte d'administration en ligne de commande.
 * Usage : php artisan webx:create-admin
 *     ou : php artisan webx:create-admin --name="…" --email="…" --role=super_admin   (mot de passe demandé)
 */
class CreateAdmin extends Command
{
    protected $signature = 'webx:create-admin
        {--name= : Nom complet}
        {--email= : Adresse électronique}
        {--role=super_admin : super_admin, admin, editor ou contributor}
        {--password= : Mot de passe (déconseillé : préférez la saisie masquée)}';

    protected $description = 'Crée un compte d’administration du back-office Web-X';

    /** Ancien nom conservé pour compatibilité. */
    protected $aliases = ['cemessaf:create-admin'];

    public function handle(): int
    {
        $name = $this->option('name') ?: text('Nom complet', required: true);
        $email = $this->option('email') ?: text('Adresse électronique', required: true);
        $role = $this->option('role') ?: select('Rôle', Role::options(), default: Role::SuperAdmin->value);
        $pass = $this->option('password') ?: password('Mot de passe (12 caractères minimum, majuscules, minuscules, chiffres et symboles)', required: true);

        $validator = Validator::make(compact('name', 'email', 'role') + ['password' => $pass], [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'role' => ['required', 'in:'.implode(',', array_column(Role::cases(), 'value'))],
            'password' => ['required', Password::defaults()],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User(['name' => $name, 'email' => $email, 'role' => $role, 'password' => $pass]);
        $user->is_active = true;
        $user->email_verified_at = now();
        $user->save();

        $this->info("Compte créé : {$user->email} ({$user->role->label()}).");
        $this->line('Connexion : '.route('admin.login'));

        return self::SUCCESS;
    }
}
