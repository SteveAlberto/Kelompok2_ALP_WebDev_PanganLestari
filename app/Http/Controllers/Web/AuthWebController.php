<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use App\Services\DomainException;
use App\Services\StoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthWebController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $user = $this->authService->login(
                $validated['phone'],
                $validated['password'],
                allowAdmin: true
            );
        } catch (DomainException $e) {
            return back()
                ->withInput($request->only('phone'))
                ->withErrors(['phone' => $e->getMessage()])
                ->with('error', $e->getMessage());
        }

        Auth::login($user);
        $request->session()->regenerate();

        return match ($user->roleName()) {
            'seller' => redirect()->route('seller.dashboard')->with('success', 'Selamat datang kembali di lapak Anda.'),
            'admin' => redirect()->route('admin.reports')->with('success', 'Berhasil masuk ke panel moderasi admin.'),
            default => redirect()->route('catalog.index')->with('success', 'Berhasil masuk.'),
        };
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'min:9', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'role' => ['required', Rule::in(['buyer', 'seller'])],
        ]);

        if ($validated['role'] === 'seller') {
            $request->session()->put('register_step1', $validated);

            return redirect()->route('register.seller');
        }

        try {
            $user = $this->authService->register($validated);
        } catch (ValidationException $e) {
            return back()->withInput($request->except('password'))->withErrors($e->errors());
        } catch (DomainException $e) {
            return back()->withInput($request->except('password'))->with('error', $e->getMessage());
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('catalog.index')
            ->with('success', 'Akun pembeli berhasil dibuat.');
    }

    public function showRegisterSeller(): View|RedirectResponse
    {
        return view('auth.register-seller', [
            'districts' => StoreService::MAKASSAR_DISTRICTS,
        ]);
    }

    public function registerSeller(Request $request): RedirectResponse
    {
        $step1 = $request->session()->get('register_step1');
        if (! is_array($step1)) {
            return redirect()
                ->route('register', ['role' => 'seller'])
                ->with('error', 'Silakan lengkapi data akun terlebih dahulu.');
        }

        $step2 = $request->validate([
            'store_name' => ['required', 'string', 'max:120'],
            'district' => ['required', Rule::in(StoreService::MAKASSAR_DISTRICTS)],
            'address' => ['required', 'string', 'max:255'],
            'pickup_hours' => ['required', 'string', 'max:60'],
            'maps_url' => ['nullable', 'url', 'max:500'],
        ]);

        try {
            $user = $this->authService->register(array_merge($step1, $step2, ['role' => 'seller']));
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $request->session()->forget('register_step1');

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('seller.dashboard')
            ->with('success', 'Akun & profil lapak berhasil dibuat.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Berhasil keluar dari akun.');
    }
}
