<?php

function fcmTestKeyPair(): array
{
    static $pair = null;

    if ($pair === null) {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $privateKey);
        $pair = ['private' => $privateKey, 'public' => openssl_pkey_get_details($key)['key']];
    }

    return $pair;
}

function fcmServiceAccount(array $overrides = []): string
{
    return json_encode(array_merge([
        'type' => 'service_account',
        'project_id' => 'coolify-alerts',
        'private_key_id' => 'abc123',
        'private_key' => fcmTestKeyPair()['private'],
        'client_email' => 'coolify@coolify-alerts.iam.gserviceaccount.com',
        'token_uri' => 'https://oauth2.googleapis.com/token',
    ], $overrides));
}
