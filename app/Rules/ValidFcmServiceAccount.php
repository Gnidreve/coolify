<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidFcmServiceAccount implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $account = is_string($value) && strlen($value) <= 16384 ? json_decode($value, true) : null;

        if (! is_array($account) || ($account['type'] ?? null) !== 'service_account') {
            $fail('The :attribute must be the JSON key file of a Firebase service account.');

            return;
        }

        if (! is_string($account['project_id'] ?? null) || ! preg_match('/^[a-z][a-z0-9-]{4,28}[a-z0-9]$/', $account['project_id'])
            || ! filter_var($account['client_email'] ?? null, FILTER_VALIDATE_EMAIL)
            || ! is_string($account['private_key'] ?? null) || openssl_pkey_get_private($account['private_key']) === false) {
            $fail('The :attribute must contain a valid project_id, client_email, and private_key.');
        }
    }
}
