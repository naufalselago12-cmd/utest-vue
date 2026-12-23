<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\User;
use DateTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function index(): Response|RedirectResponse
    {
        if (Auth::check()) {
            return redirect(Auth::user()->level === 'Admin' ? '/admin-dashboard' : '/dashboard');
        }

        return Inertia::render('Auth/Login');
    }

    public function register(): Response|RedirectResponse
    {
        if (Auth::check()) {
            return redirect(Auth::user()->level === 'Admin' ? '/admin-dashboard' : '/dashboard');
        }

        return Inertia::render('Auth/Register');
    }

    public function loginAct(Request $request): RedirectResponse
    {
        $username = $request->input('login-username');
        $plainPassword = (string) $request->input('login-password');

        $user = User::where('username', $username)->first();

        if (! $user) {
            return redirect('/login')->with('error', 'invalid_user');
        }

        $isBcryptValid = str_starts_with($user->password, '$2y$') || str_starts_with($user->password, '$2b$');
        $authenticated = false;

        if ($isBcryptValid) {
            $authenticated = Hash::check($plainPassword, $user->password);
        } elseif (hash_equals($user->password, sha1(md5($plainPassword)))) {
            // Upgrade legacy sha1(md5()) hash to Bcrypt transparently on first login
            $user->password = Hash::make($plainPassword);
            $user->save();
            $authenticated = true;
        }

        if (! $authenticated) {
            return redirect('/login')->with('error', 'invalid_user');
        }

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->level === 'Admin') {
            return redirect('/admin-dashboard');
        }

        if ($user->level === 'Peserta') {
            return redirect('/dashboard');
        }

        Auth::logout();

        return redirect('/login')->with('error', 'invalid_level');
    }

    public function registerAct(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $tglLahir = $validated['register-tgl-lahir'];
        $umur = $this->hitungUmur($tglLahir);

        if ($umur < 17) {
            return redirect('/register')->withInput()->with('error', 'invalid_age');
        }

        $user = User::create([
            'username' => $validated['register-username'],
            'password' => Hash::make($validated['register-password']),
            'nama' => $validated['register-nama-lengkap'],
            'tgl_lahir' => $tglLahir,
            'jk' => $validated['register-jenis-kelamin'],
            'email' => $validated['register-email'],
            'telp' => $validated['register-no-telpon'],
            'alamat' => $validated['register-alamat'],
            'statusaktif' => 'Y',
            'stat_tes' => '',
            'level' => 'Peserta',
        ]);

        if (! $user) {
            return redirect('/register')->with('error', 'invalid_user');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/dashboard');
    }

    private function hitungUmur(?string $tgl): int
    {
        if (empty($tgl)) {
            return 0;
        }

        $tanggal = new DateTime($tgl);
        $today = new DateTime('today');

        return $today->diff($tanggal)->y;
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
