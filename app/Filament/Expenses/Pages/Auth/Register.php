<?php

namespace App\Filament\Expenses\Pages\Auth;

use Closure;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class Register extends BaseRegister
{
    public static function isEnabled(): bool
    {
        return filled(config('registration.invite_code'));
    }

    public static function isValidInviteCode(mixed $code): bool
    {
        return self::isEnabled()
            && is_string($code)
            && hash_equals((string) config('registration.invite_code'), $code);
    }

    public function mount(): void
    {
        abort_unless(self::isEnabled(), 404);

        parent::mount();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getNameFormComponent(),
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
                TextInput::make('invite_code')
                    ->label('Código de convite')
                    ->required()
                    ->dehydrated(false)
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (! self::isValidInviteCode($value)) {
                            $fail('Código de convite inválido.');
                        }
                    }),
            ]);
    }
}
