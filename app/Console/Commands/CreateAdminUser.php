<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdminUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sipak:create-admin
                            {--name= : Nama lengkap admin/petugas}
                            {--email= : Alamat email institusi admin}
                            {--nip= : NIP / ID Petugas}
                            {--department=UPT Laboratorium & Sarana Kampus : Unit kerja petugas}
                            {--phone= : Nomor telepon/WhatsApp}
                            {--password= : Password akun admin (minimal 8 karakter)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mekanisme terkontrol pembuatan akun Admin / Petugas Kampus melalui CLI server';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Nama Lengkap Admin / Petugas');
        $email = $this->option('email') ?: $this->ask('Email Institusi');
        $nip = $this->option('nip') ?: $this->ask('NIP / Nomor Induk Petugas');
        $department = $this->option('department') ?: 'UPT Laboratorium & Sarana Kampus';
        $phone = $this->option('phone') ?: '081100000000';
        $password = $this->option('password') ?: $this->secret('Password Admin (minimal 8 karakter)');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'nim_nip' => $nip,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'nim_nip' => ['required', 'string', 'max:30', 'unique:users,nim_nip'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return self::FAILURE;
        }

        $admin = User::create([
            'name' => $name,
            'email' => strtolower(trim($email)),
            'nim_nip' => trim($nip),
            'role' => User::ROLE_ADMIN,
            'department' => $department,
            'phone' => $phone,
            'password' => Hash::make($password),
            'email_verified_at' => now(),
        ]);

        $this->info("Akun Admin berhasil dibuat: {$admin->name} ({$admin->email}) - NIP: {$admin->nim_nip}");

        return self::SUCCESS;
    }
}
