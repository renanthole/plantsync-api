<?php

namespace Database\Seeders;

use App\Enums\Specialty;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PhysiotherapyStaffSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $staff = [
            ['registration_number' => '393158-F', 'name' => 'Nathália do Nascimento Silva', 'document' => '44641484848', 'email' => 'nathalianascimentosulva@gmail.com', 'phone' => '17997681424', 'specialty' => Specialty::Physiotherapist],
            ['registration_number' => '393252-F', 'name' => 'Maria Clara da Silva Ribeiro', 'document' => '48659475828', 'email' => 'mariacr150876@gmail.com', 'phone' => '17997688198', 'specialty' => Specialty::Physiotherapist],
            ['registration_number' => '371055-F', 'name' => 'Victor Henrique Trindade', 'document' => '47818606807', 'email' => 'victortrindade1402@gmail.com', 'phone' => '17991392798', 'specialty' => Specialty::Physiotherapist],
            ['registration_number' => '401001-F', 'name' => 'Reinandael Soares da Silva', 'document' => '07502296590', 'email' => 'reinandael.soares@gmail.com', 'phone' => '1791006921', 'specialty' => Specialty::Physiotherapist],
            ['registration_number' => '299478-F', 'name' => 'Thayrine Fernandes', 'document' => '46349848810', 'email' => 'thaayrine_feernandes@hotmail.com', 'phone' => '17997780509', 'specialty' => Specialty::Physiotherapist],
            ['registration_number' => '399084-F', 'name' => 'Carlos Henrique Lima Silva', 'document' => '43631133839', 'email' => 'henriquecarlo80@gmail.com', 'phone' => '17997780509', 'specialty' => Specialty::Physiotherapist],
            ['registration_number' => '253297-F', 'name' => 'Eliane Kamikawachi Kodawara', 'document' => '37276068862', 'email' => 'lihkodawara@hotmail.com', 'phone' => '17981405818', 'specialty' => Specialty::Physiotherapist],
            ['registration_number' => '218981-F', 'name' => 'Alberto Luiz Lopes Eduardo', 'document' => '38374637889', 'email' => 'ftalbertolopes2014@gmail.com', 'phone' => '17991571597', 'specialty' => Specialty::Physiotherapist],
            ['registration_number' => '405097-F', 'name' => 'Beatriz Tiemi Iwassa', 'document' => '46067903857', 'email' => 'beatriztiemi18@gmail.com', 'phone' => '17996222620', 'specialty' => Specialty::Physiotherapist],
            ['registration_number' => '424796-F', 'name' => 'Vitória Romera Calssen', 'document' => '49588274800', 'email' => 'vitoriarcallsen@gmail.com', 'phone' => '17996359018', 'specialty' => Specialty::Physiotherapist],
            ['registration_number' => '424650-F', 'name' => 'Ludmila Vitória Zanini', 'document' => '41581368810', 'email' => 'fisiozanini@gmail.com', 'phone' => '17991720020', 'specialty' => Specialty::Physiotherapist],
            ['registration_number' => '296681-F', 'name' => 'Tayná Francielle de Sousa Domingos Lima', 'document' => '44280810818', 'email' => 'taynaivan@gmail.com', 'phone' => '17992378984', 'specialty' => Specialty::Physiotherapist],
            ['registration_number' => '392866-F', 'name' => 'Guilherme Gustavo Horohiva da Silva', 'document' => '35672383882', 'email' => 'guilherme.g.h.silva@hotmail.com', 'phone' => '17997057547', 'specialty' => Specialty::Physiotherapist],
        ];

        foreach ($staff as $person) {
            User::create([
                'name'                => $person['name'],
                'email'               => $person['email'],
                'password'            => Hash::make('12345678'),
                'phone'               => $person['phone'],
                'document'            => $person['document'],
                'role'                => UserRole::Collaborator,
                'specialty'           => $person['specialty'],
                'registration_number' => $person['registration_number'],
                'reset_password'      => true,
            ]);
        }
    }
}
