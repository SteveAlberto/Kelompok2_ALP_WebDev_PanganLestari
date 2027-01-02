<?php

namespace App\Services;

use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        private readonly StoreService $storeService,
    ) {}

    public function normalizePhone(string $phone): string
    {
        $cleaned = preg_replace('/[^0-9+]/', '', trim($phone)) ?? '';

        if (str_starts_with($cleaned, '+62')) {
            $cleaned = '62' . substr($cleaned, 3);
        } elseif (str_starts_with($cleaned, '08')) {
            $cleaned = '62' . substr($cleaned, 1);
        }

        if (! preg_match('/^628[0-9]{7,13}$/', $cleaned)) {
            throw ValidationException::withMessages([
                'phone' => ['Nomor WhatsApp harus valid (format 08xxx atau 628xxx).'],
            ]);
        }

        return $cleaned;
    }

    public function register(array $data): User
    {
        $roleName = $data['role'] ?? 'buyer';
        if (! in_array($roleName, ['buyer', 'seller'], true)) {
            throw new DomainException(
                'FORBIDDEN_ROLE',
                'Pendaftaran publik hanya diperbolehkan untuk role buyer atau seller.',
                403
            );
        }

        $phone = $this->normalizePhone((string) $data['phone']);

        $district = null;
        if (! empty($data['district'])) {
            $district = $this->storeService->normalizeDistrict((string) $data['district']);
        }

        try {
            return DB::transaction(function () use ($data, $roleName, $phone, $district) {
                if (User::where('phone', $phone)->lockForUpdate()->exists()) {
                    throw ValidationException::withMessages([
                        'phone' => ['Nomor WhatsApp sudah terdaftar.'],
                    ]);
                }

                $role = Role::where('name', $roleName)->firstOrFail();

                $user = User::create([
                    'role_id' => $role->id,
                    'name' => trim((string) $data['name']),
                    'phone' => $phone,
                    'district' => $district,
                    'password' => Hash::make((string) $data['password']),
                ]);

                if ($roleName === 'seller') {
                    $storeDistrict = $this->storeService->normalizeDistrict((string) ($data['district'] ?? ''));
                    $mapsUrl = $this->storeService->validateMapsUrl($data['maps_url'] ?? null);

                    Store::create([
                        'user_id' => $user->id,
                        'store_name' => trim((string) $data['store_name']),
                        'address' => trim((string) $data['address']),
                        'district' => $storeDistrict,
                        'pickup_hours' => trim((string) ($data['pickup_hours'] ?? '08:00-19:00 WITA')) ?: '08:00-19:00 WITA',
                        'maps_url' => $mapsUrl,
                        'is_open' => true,
                        'average_rating' => 0.00,
                        'rating_count' => 0,
                    ]);
                }

                return $user->load(['role', 'store']);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'phone' => ['Nomor WhatsApp sudah terdaftar.'],
            ]);
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                throw ValidationException::withMessages([
                    'phone' => ['Nomor WhatsApp sudah terdaftar.'],
                ]);
            }
            throw $e;
        }
    }

    public function login(string $phone, string $password, bool $allowAdmin = false): User
    {
        $normalizedPhone = $this->normalizePhone($phone);

        $user = User::with(['role', 'store'])->where('phone', $normalizedPhone)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new DomainException(
                'INVALID_CREDENTIALS',
                'Nomor WhatsApp atau kata sandi salah.',
                401
            );
        }

        if (! $allowAdmin && $user->hasRole('admin')) {
            throw new DomainException(
                'ADMIN_WEB_ONLY',
                'Akun admin hanya dapat masuk melalui panel web.',
                403
            );
        }

        return $user;
    }

    public function updateProfile(User $user, array $data): User
    {
        $updates = [];
        $changingPhone = false;
        $changingPassword = ! empty($data['password']);

        if (array_key_exists('name', $data) && $data['name'] !== null) {
            $updates['name'] = trim((string) $data['name']);
        }

        if (array_key_exists('phone', $data) && $data['phone'] !== null) {
            $phone = $this->normalizePhone((string) $data['phone']);
            if ($phone !== $user->phone) {
                $changingPhone = true;
                $duplicate = User::where('phone', $phone)->where('id', '!=', $user->id)->exists();
                if ($duplicate) {
                    throw ValidationException::withMessages([
                        'phone' => ['Nomor WhatsApp sudah digunakan oleh akun lain.'],
                    ]);
                }
                $updates['phone'] = $phone;
            }
        }

        if ($changingPhone || $changingPassword) {
            $currentPassword = (string) ($data['current_password'] ?? '');
            if ($currentPassword === '' || ! Hash::check($currentPassword, $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => ['Kata sandi saat ini wajib diisi dan harus sesuai untuk mengubah nomor WhatsApp atau kata sandi.'],
                ]);
            }
        }

        if (array_key_exists('district', $data)) {
            $updates['district'] = filled($data['district'])
                ? $this->storeService->normalizeDistrict((string) $data['district'])
                : null;
        }

        if ($changingPassword) {
            $updates['password'] = Hash::make((string) $data['password']);
        }

        if ($updates !== []) {
            try {
                $user->update($updates);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'phone' => ['Nomor WhatsApp sudah digunakan oleh akun lain.'],
                ]);
            } catch (QueryException $e) {
                if ((string) $e->getCode() === '23000') {
                    throw ValidationException::withMessages([
                        'phone' => ['Nomor WhatsApp sudah digunakan oleh akun lain.'],
                    ]);
                }
                throw $e;
            }
        }

        if ($changingPassword) {
            $currentToken = $user->currentAccessToken();
            $currentTokenId = is_object($currentToken) && isset($currentToken->id) ? $currentToken->id : null;
            $user->tokens()
                ->when($currentTokenId !== null, fn ($q) => $q->where('id', '!=', $currentTokenId))
                ->delete();

            $sessionTable = (string) config('session.table', 'sessions');
            if (config('session.driver') === 'database' && Schema::hasTable($sessionTable)) {
                $currentSessionId = app()->bound('session.store') ? session()->getId() : null;
                DB::table($sessionTable)
                    ->where('user_id', $user->id)
                    ->when($currentSessionId, fn ($q) => $q->where('id', '!=', $currentSessionId))
                    ->delete();
            }
        }

        return $user->fresh(['role', 'store']);
    }
}
