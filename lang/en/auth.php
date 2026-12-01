<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used during authentication for various
    | messages that we need to display to the user. You are free to modify
    | these language lines according to your application's requirements.
    |
    */

    'failed' => 'These credentials do not match our records.',
    'password' => 'The provided password is incorrect.',
    'throttle' => 'Too many login attempts. Please try again in :seconds seconds.',
    'inactive' => 'This account is not active. Please contact the administration.',
    'session_revoked' => 'Your session was ended. Please sign in again.',

    'otp' => [
        'title' => 'Two-factor verification',
        'subtitle' => 'Enter the verification code sent to your email.',
        'security_title' => 'Security settings',
        'security_subtitle' => 'Manage two-factor authentication for your account.',
        'toggle_label' => 'Email verification code (OTP)',
        'status_on' => 'A one-time code is required each time you sign in.',
        'status_off' => 'Two-factor verification is currently disabled.',
        'badge_on' => 'On',
        'badge_off' => 'Off',
        'enable_label' => 'Enable email OTP sign-in',
        'disable_label' => 'Disable email OTP sign-in',
        'confirm_password' => 'Confirm your password',
        'save' => 'Save security settings',
        'code_label' => 'Verification code',
        'code_hint' => 'The code expires 10 minutes after it is sent.',
        'verify_button' => 'Verify and sign in',
        'resend' => "Didn't get the code? Resend",
        'back_to_login' => 'Back to sign in',
        'resent' => 'A new verification code has been sent.',
        'invalid' => 'The verification code is invalid or has expired.',
        'requires_email' => 'An email address is required to enable OTP sign-in.',
        'unchanged' => 'No changes were made.',
        'enabled_notice' => 'Two-factor verification is now enabled. You will need a code each time you sign in.',
        'disabled_notice' => 'Two-factor verification has been disabled.',
        'subject' => 'Your sign-in verification code',
        'line_code' => 'Your verification code is: :code',
        'line_expiry' => 'This code expires in :minutes minutes.',
        'line_ignore' => 'If you did not attempt to sign in, you can ignore this email.',
        'sms_body' => 'Your verification code is :code. It expires in :minutes minutes. Do not share it with anyone.',
        'channel_label' => 'Delivery channel',
        'channel_email' => 'Email',
        'channel_sms' => 'SMS',
        'requires_phone' => 'A phone number is required to enable SMS OTP sign-in.',
        'requires_contact' => 'An email address or phone number is required to enable OTP sign-in.',
    ],

    'sessions' => [
        'title' => 'Active sessions',
        'subtitle' => 'Devices currently signed in to your account.',
        'this_device' => 'This device',
        'device' => 'Device',
        'ip' => 'IP address',
        'last_active' => 'Last active',
        'revoke' => 'Revoke',
        'revoke_others' => 'Sign out all other devices',
        'empty' => 'No active sessions found.',
        'revoked' => 'Session revoked.',
        'revoked_self' => 'You have been signed out.',
        'others_revoked' => 'All other sessions were signed out.',
        'confirm_revoke' => 'Revoke this session? The device will be signed out.',
        'confirm_revoke_others' => 'Sign out all other devices?',
    ],

];
