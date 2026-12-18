<?php

namespace App\Http\Controllers;

use App\Http\Middleware\BindSessionToClient;
use App\Models\AuthModel;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;

    private const LOGIN_LOCK_SECONDS = 300;

    public function login()
    {
        return view('auth.login');
    }

    public function login_post(Request $request)
    {
        $request->validate([
            'nik'      => 'required|integer|min:1|max:2147483647',
            'password' => 'required|string|max:255',
        ], [
            'nik.required'      => 'Isi NIK.',
            'nik.integer'       => 'NIK hanya boleh angka.',
            'password.required' => 'Isi password.',
        ]);

        $loginLockKey = 'login:'.$request->nik;

        if (RateLimiter::tooManyAttempts($loginLockKey, self::MAX_LOGIN_ATTEMPTS))
        {
            $minutesLeft = ceil(RateLimiter::availableIn($loginLockKey) / 60);

            Log::channel('security')->warning('login.locked', [
                'username' => (int) $request->nik,
                'ip'       => $request->ip(),
            ]);

            return back()
                ->withErrors(['login' => 'Terlalu sering salah. Coba lagi dalam '.$minutesLeft.' menit.'])
                ->onlyInput('nik');
        }

        $employee = AuthModel::findByNik($request->nik);

        if (! $this->passwordMatches($employee, $request->password))
        {
            RateLimiter::hit($loginLockKey, self::LOGIN_LOCK_SECONDS);

            return back()->withErrors(['login' => 'NIK atau password salah.'])->onlyInput('nik');
        }

        if ((int) $employee->status !== AuthModel::STATUS_ACTIVE)
        {
            return back()->withErrors(['login' => $this->inactiveAccountMessage((int) $employee->status)])->onlyInput('nik');
        }

        RateLimiter::clear($loginLockKey);

        Auth::login($employee);
        $request->session()->regenerate();
        BindSessionToClient::bind($request);

        return redirect()->route('home');
    }

    public function register()
    {
        return view('auth.register');
    }

    public function register_post(Request $request)
    {
        $request->validate([
            'nik'      => 'required|integer|min:1|max:2147483647',
            'no_ktp'   => ['required', 'regex:/^[0-9]{16}$/'],
            'name'     => 'required|string|max:100',
            'password' => 'required|string|min:8|max:255|confirmed',
        ], [
            'nik.required'       => 'Isi NIK.',
            'nik.integer'        => 'NIK hanya boleh angka.',
            'no_ktp.required'    => 'Isi nomor KTP.',
            'no_ktp.regex'       => 'Nomor KTP harus 16 angka.',
            'name.required'      => 'Isi nama lengkap.',
            'password.required'  => 'Isi password.',
            'password.min'       => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Kedua password tidak sama.',
        ]);

        if (AuthModel::isNikRegistered($request->nik))
        {
            return $this->nikAlreadyRegistered();
        }

        try
        {
            AuthModel::register($request->nik, $request->no_ktp, $request->name, $request->password);
        }
        catch (UniqueConstraintViolationException)
        {
            return $this->nikAlreadyRegistered();
        }

        return redirect()->route('login')->with('success', 'Pendaftaran terkirim. Anda bisa masuk setelah disetujui HCM.');
    }

    private function nikAlreadyRegistered()
    {
        return back()->withErrors(['nik' => 'NIK ini sudah terdaftar.'])->onlyInput('nik', 'no_ktp', 'name');
    }

    public function password_edit()
    {
        return view('auth.change-password', [
            'isRequired' => Auth::user()->must_change_password,
        ]);
    }

    public function password_update(Request $request)
    {
        $employee = Auth::user();

        $request->validate([
            'current_password' => 'required|string|max:255|current_password',
            'password'         => [
                'required',
                'string',
                'max:72',
                'confirmed',
                'different:current_password',
                'not_regex:/'.$employee->nik.'/',
                Password::min(8)->letters()->numbers(),
            ],
        ], [
            'current_password.required'         => 'Isi password saat ini.',
            'current_password.current_password' => 'Password saat ini salah.',
            'password.required'                 => 'Isi password baru.',
            'password.confirmed'                => 'Kedua password tidak sama.',
            'password.different'                => 'Password baru tidak boleh sama dengan yang lama.',
            'password.not_regex'                => 'Password baru tidak boleh berisi NIK Anda.',
            'password.min'                      => 'Password baru minimal 8 karakter.',
            'password.max'                      => 'Password baru maksimal 72 karakter.',
            'password.letters'                  => 'Password baru harus ada hurufnya.',
            'password.numbers'                  => 'Password baru harus ada angkanya.',
        ]);

        $employee->changePassword($request->password);
        $request->session()->regenerate();

        Log::channel('security')->info('password.changed', [
            'username' => $employee->nik,
            'ip'       => $request->ip(),
        ]);

        return redirect()->route('home')->with('success', 'Password sudah diganti.');
    }

    private function passwordMatches(?AuthModel $employee, string $password)
    {
        if (! $employee)
        {
            Hash::make($password);

            return false;
        }

        return Hash::check($password, (string) $employee->password);
    }

    private function inactiveAccountMessage(int $status)
    {
        return match ($status)
        {
            AuthModel::STATUS_PENDING  => 'Akun Anda belum disetujui HCM. Mohon tunggu.',
            AuthModel::STATUS_REJECTED => 'Pendaftaran Anda ditolak. Hubungi HCM.',
            default                    => 'Akun Anda tidak aktif. Hubungi HCM.',
        };
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
