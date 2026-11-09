<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt(['email' => strtolower(trim($credentials['email'])), 'password' => $credentials['password']], $remember)) {
            $request->session()->regenerate();

            /** @var User $user */
            $user = Auth::user();

            return redirect()->intended(
                $user->isAdmin() ? route('admin.dashboard') : route('student.dashboard')
            )->with('success', "Selamat datang kembali, {$user->name}!");
        }

        return back()->withErrors([
            'email' => 'Kredensial yang Anda masukkan tidak cocok dengan data kami.',
        ])->onlyInput('email');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    /**
     * Registrasi publik hanya membuat akun dengan peran 'mahasiswa'.
     * Pembuatan akun admin dikontrol khusus melalui CLI/Seeder server.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'nim_nip' => ['required', 'string', 'max:30', 'unique:users,nim_nip'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'department' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'nim_nip.required' => 'NIM mahasiswa wajib diisi.',
            'nim_nip.unique' => 'NIM ini sudah terdaftar pada sistem.',
            'email.required' => 'Email kampus wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar pada sistem.',
            'department.required' => 'Program studi / jurusan wajib diisi.',
            'phone.required' => 'Nomor telepon/WhatsApp aktif wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal terdiri dari 8 karakter.',
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'nim_nip' => trim($validated['nim_nip']),
            'email' => strtolower(trim($validated['email'])),
            'role' => User::ROLE_MAHASISWA, // Dikunci ke peran mahasiswa untuk registrasi publik
            'department' => trim($validated['department']),
            'phone' => trim($validated['phone']),
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('student.dashboard')
            ->with('success', 'Akun mahasiswa berhasil dibuat. Silakan pilih alat laboratorium yang ingin dipinjam.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda telah berhasil keluar dari sistem.');
    }
}

