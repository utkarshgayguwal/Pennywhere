<?php

namespace Tests\Feature\Auth;

use OpenSSLAsymmetricKey;

/**
 * A made-up phone or computer that keeps one passkey and signs with it, as WebAuthn describes. Only for tests.
 */
class FakeDevice
{
    private readonly OpenSSLAsymmetricKey $key;

    private readonly string $id;

    private string $userHandle = '';

    public function __construct(private readonly string $website = 'http://localhost:5173')
    {
        $this->key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        $this->id = random_bytes(16);
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function create(array $options): array
    {
        $this->userHandle = $options['user']['id'];
        $point = openssl_pkey_get_details($this->key)['ec'];
        // The public key: type EC2, algorithm ES256, curve P-256, x and y.
        $publicKey = "\xa5\x01\x02\x03\x26\x20\x01\x21\x58\x20".str_pad($point['x'], 32, "\0", STR_PAD_LEFT)."\x22\x58\x20".str_pad($point['y'], 32, "\0", STR_PAD_LEFT);
        $data = $this->data($options['rp']['id'], "\x45").str_repeat("\0", 16).pack('n', strlen($this->id)).$this->id.$publicKey;

        return $this->credential([
            'clientDataJSON' => $this->encode($this->client('webauthn.create', $options['challenge'])),
            // {"fmt": "none", "attStmt": {}, "authData": …}
            'attestationObject' => $this->encode("\xa3\x63fmt\x64none\x67attStmt\xa0\x68authData\x58".chr(strlen($data)).$data),
        ]);
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function sign(array $options): array
    {
        $data = $this->data($options['rpId'], "\x05");
        $client = $this->client('webauthn.get', $options['challenge']);
        openssl_sign($data.hash('sha256', $client, true), $signature, $this->key, OPENSSL_ALGO_SHA256);

        return $this->credential([
            'clientDataJSON' => $this->encode($client),
            'authenticatorData' => $this->encode($data),
            'signature' => $this->encode($signature),
            'userHandle' => $this->userHandle,
        ]);
    }

    /** The hashed domain, flags (the user was there and unlocked the device) and a counter that stays at zero. */
    private function data(string $domain, string $flags): string
    {
        return hash('sha256', $domain, true).$flags."\0\0\0\0";
    }

    private function client(string $type, string $challenge): string
    {
        return json_encode(['type' => $type, 'challenge' => $challenge, 'origin' => $this->website, 'crossOrigin' => false], JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param  array<string, string>  $response
     * @return array<string, mixed>
     */
    private function credential(array $response): array
    {
        return ['id' => $this->encode($this->id), 'rawId' => $this->encode($this->id), 'type' => 'public-key', 'response' => $response, 'clientExtensionResults' => []];
    }

    private function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
