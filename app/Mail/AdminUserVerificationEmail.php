<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class AdminUserVerificationEmail extends Mailable
{
    /**
     * The user instance.
     *
     * @var \App\Models\User
     */
    public $user;
    public $token;

    /**
     * Create a new message instance.
     *
     * @param  \App\Models\User  $user
     * @param  string  $token
     * @return void
     */
    public function __construct($user, $token)
    {
        $this->user = $user;
        $this->token = $token;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        // Set the subject of the email
        $this->subject(__('User Verification by Admin'));

        // Return the email with markdown content
        return $this->markdown('emails.admin.verify-user', [
            'user' => $this->user,
            'token' => $this->token,
            'verificationUrl' => route('admin.verify.user', ['token' => $this->token]) // URL with token for admin to verify user
        ]);
    }
}
