<?php

namespace App\Listeners;

use Illuminate\Support\Str;
use App\Models\User;
use App\Mail\AdminUserVerificationEmail;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Mail;

class SendAdminUserVerifiedEmail
{
    /**
     * Handle the event.
     *
     * @param  \Illuminate\Auth\Events\Verified  $event
     * @return void
     */
    public function handle(Verified $event)
    {
        // Get the user who just verified their email
        $user = $event->user;
        $userId =  $user->id;
        // Retrieve the user
        $user = User::findOrFail($userId);

        // Generate a unique verification token
        $token = Str::random(60);

        // Store the token in the users table
        $user->verified_by_admin = false;
        $user->verification_token = $token;
        $user->save();
        // Query all users with the "admin" role
        $adminUsers = \App\Models\User::where('role', '1')->get(); // Or use User::role('admin')->get() if using Spatie

        // Send an email to all admin users about the new verified user
        foreach ($adminUsers as $admin) {
            Mail::to($admin->email)->send(new AdminUserVerificationEmail($user, $token));
        }
    }
}
