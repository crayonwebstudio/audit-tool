<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;  // Import Verified event
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use App\Listeners\SendAdminUserVerifiedEmail;  // Import the listener to send admin notification
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for your application.
     *
     * @var array
     */
    protected $listen = [
        // Send email verification notification when a user registers
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],

        // Notify admin when a user successfully verifies their email
        Verified::class => [
            SendAdminUserVerifiedEmail::class,  // Listener for verified event
        ],

        // Socialite providers (if you're using social login integrations)
        \SocialiteProviders\Manager\SocialiteWasCalled::class => [
            \SocialiteProviders\Azure\AzureExtendSocialite::class . '@handle',
            \SocialiteProviders\Apple\AppleExtendSocialite::class . '@handle'
        ],
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        parent::boot();

        //
    }
}
