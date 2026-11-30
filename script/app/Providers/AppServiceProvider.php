<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Gloudemans\Shoppingcart\Cart;
use Gloudemans\Shoppingcart\Contracts\InstanceIdentifier;
use Carbon\Carbon;

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        //
    }

    public function boot()
    {
        if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
            URL::forceScheme('https');
        }

        // Register custom checkout_restore macro for Cart (preserves database records during direct checkout)
        Cart::macro('checkout_restore', function ($identifier) {
            if ($identifier instanceof InstanceIdentifier) {
                $identifier = $identifier->getInstanceIdentifier();
            }

            $currentInstance = $this->currentInstance();

            $stored = $this->getConnection()->table($this->getTableName())
                ->where('identifier', $identifier)
                ->where(function ($query) use ($currentInstance) {
                    $query->where('instance', $currentInstance)
                          ->orWhere('instance', 'default');
                })
                ->first();

            if (!$stored) {
                $stored = $this->getConnection()->table($this->getTableName())
                    ->where('identifier', $identifier)
                    ->first();
            }

            if ($stored) {
                $storedContent = ($this->getConnection()->getDriverName() === 'pgsql')
                    ? unserialize(base64_decode(data_get($stored, 'content')))
                    : unserialize(data_get($stored, 'content'));

                $this->instance($currentInstance);
                $content = $this->getContent();

                if (!empty($storedContent)) {
                    foreach ($storedContent as $cartItem) {
                        $content->put($cartItem->rowId, $cartItem);
                    }
                }

                $this->events->dispatch('cart.restored');
                $this->session->put($this->instance, $content);

                // Populate 'default' instance so storefront blade views and calculations can read it
                if ($currentInstance !== 'default') {
                    $this->instance('default');
                    $defaultContent = $this->getContent();
                    if (!empty($storedContent)) {
                        foreach ($storedContent as $cartItem) {
                            $defaultContent->put($cartItem->rowId, $cartItem);
                        }
                    }
                    $this->session->put($this->instance, $defaultContent);
                    $this->instance($currentInstance);
                }

                $this->createdAt = Carbon::parse(data_get($stored, 'created_at'));
                $this->updatedAt = Carbon::parse(data_get($stored, 'updated_at'));
            }
        });

        if (app()->environment('production') && config('app.debug') === true) {
            Log::critical('SECURITY WARNING: APP_DEBUG is TRUE in production environment.');
        }

        try {
            $key = get_secret('AWS_ACCESS_KEY_ID');
            $secret = get_secret('AWS_SECRET_ACCESS_KEY');
            $region = get_secret('AWS_DEFAULT_REGION', 'us-east-1');

            if (!empty($key) && !empty($secret)) {
                Config::set('services.ses.key', $key);
                Config::set('services.ses.secret', $secret);
                Config::set('services.ses.region', $region);
            }
        } catch (\Throwable $e) {
            Log::error('SES DB credentials load failed: ' . $e->getMessage());
        }

        try {
            $mailDriver = config('mail.driver', env('MAIL_MAILER', 'smtp'));

            if ($mailDriver === 'smtp') {
                $username = get_secret('MAIL_USERNAME');
                $password = get_secret('MAIL_PASSWORD');

                if (!empty($username) && !empty($password)) {
                    Config::set('mail.username', $username);
                    Config::set('mail.password', $password);
                }
            }
        } catch (\Throwable $e) {
            Log::error('SMTP DB credentials load failed: ' . $e->getMessage());
        }
    }
}