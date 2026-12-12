<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Laravel\Socialite\Contracts\User as SocialiteUser;

class AutenticacionInstitucionalService
{
    public function correoEsInstitucional(string $email): bool
    {
        $correoNormalizado = strtolower(trim($email));
        if (! str_contains($correoNormalizado, '@')) {
            return false;
        }

        $dominio = Str::after($correoNormalizado, '@');
        $dominioPermitido = strtolower((string) config('services.microsoft.allowed_domain', 'ipss.cl'));

        return $dominio === $dominioPermitido || str_ends_with($dominio, ".{$dominioPermitido}");
    }

    /**
     * Vincula o aprovisiona un usuario institucional a partir de la respuesta OAuth2 de Microsoft 365.
     */
    public function autenticarDesdeMicrosoft(SocialiteUser $msUser): User
    {
        $email = strtolower(trim((string) $msUser->getEmail()));
        if ($email === '' || ! $this->correoEsInstitucional($email)) {
            throw new InvalidArgumentException(
                'Solo se permite el acceso con cuentas institucionales @ipss.cl.'
            );
        }

        $microsoftId = (string) $msUser->getId();

        $user = User::where('microsoft_id', $microsoftId)
            ->orWhere('email', $email)
            ->first();

        if ($user !== null) {
            if (! $user->activo) {
                throw new InvalidArgumentException(
                    'Tu cuenta institucional se encuentra desactivada. Contacta a Coordinación.'
                );
            }

            $user->microsoft_id ??= $microsoftId;
            $user->email_verified_at ??= now();

            if ($user->isDirty()) {
                $user->save();
            }

            return $user;
        }

        return User::create([
            'name' => $msUser->getName() ?: Str::before($email, '@'),
            'email' => $email,
            'microsoft_id' => $microsoftId,
            'rol' => User::ROL_ESTUDIANTE,
            'activo' => true,
            'password' => null,
            'email_verified_at' => now(),
        ]);
    }

    public function rutaPanelPorRol(User $user): string
    {
        return match ($user->rol) {
            User::ROL_ADMIN => 'admin.panel',
            User::ROL_COORDINADOR => 'coordinador.panel',
            User::ROL_SUPERVISOR => 'supervisor.panel',
            default => 'estudiante.panel',
        };
    }
}
