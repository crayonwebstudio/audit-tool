@component('mail::message')
# User Verification Request

A new user has registered and requires admin verification.

### User Details:

- **Name**: {{ $user->name }}
- **Email**: {{ $user->email }}

 

If you did not authorize this user registration, no action is needed.

Thanks,<br>
{{ config('app.name') }}
@endcomponent
