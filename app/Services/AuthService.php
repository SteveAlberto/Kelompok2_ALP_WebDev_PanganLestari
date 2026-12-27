<?php

namespace App\Services;

use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        private readonly StoreService $storeService,
    ) {}

    /**
     * Normalisasi nomor WhatsApp (08xxx / +628xxx / 628xxx -> 628xxx).
     */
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

        if (User::where('phone', $phone)->exists()) {
            throw ValidationException::withMessages([
                'phone' => ['Nomor WhatsApp sudah terdaftar.'],
            ]);
        }

        $district = null;
        if (! empty($data['district'])) {
            $district = $this->storeService->normalizeDistrict((string) $data['district']);
        }

        return DB::transaction(function () use ($data, $roleName, $phone, $district) {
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

        if (array_key_exists('name', $data) && $data['name'] !== null) {
            $updates['name'] = trim((string) $data['name']);
        }

        if (array_key_exists('phone', $data) && $data['phone'] !== null) {
            $phone = $this->normalizePhone((string) $data['phone']);
            $duplicate = User::where('phone', $phone)->where('id', '!=', $user->id)->exists();
            if ($duplicate) {
                throw ValidationException::withMessages([
                    'phone' => ['Nomor WhatsApp sudah digunakan oleh akun lain.'],
                ]);
            }
            $updates['phone'] = $phone;
        }

        if (array_key_exists('district', $data)) {
            $updates['district'] = filled($data['district'])
                ? $this->storeService->normalizeDistrict((string) $data['district'])
                : null;
        }

        if (! empty($data['password'])) {
            $updates['password'] = Hash::make((string) $data['password']);
        }

        if ($updates !== []) {
            $user->update($updates);
        }

        return $user->fresh(['role', 'store']);
    }
}
