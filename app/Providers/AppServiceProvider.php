<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use App\Mail\BrevoTransport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        app()->setLocale('es');

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Regla global de contraseñas seguras para todo SayPlan
        Password::defaults(function () {
            $rule = Password::min(10)
                ->mixedCase() // Al menos una mayúscula y una minúscula
                ->numbers()   // Al menos un número
                ->symbols();  // Al menos un símbolo (!@#$%...)

            return $this->app->environment('production')
                ? $rule->uncompromised()
                : $rule;
        });

        Mail::extend('brevo', function (array $config = []) {
            return new BrevoTransport(config('services.brevo.key'));
        });

        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            $expireMinutes = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);

            return (new MailMessage)
                ->subject('Restablecer contraseña — SayPlan')
                ->view('emails.reset-password', [
                    'url' => $url,
                    'user' => $notifiable,
                    'expireMinutes' => $expireMinutes,
                ]);
        });
    }
}
