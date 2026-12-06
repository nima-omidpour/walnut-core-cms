<?php

declare(strict_types=1);

// Ed25519 signing for releases (task 2.2, docs/07 "Updates are signed"), with libsodium.
//
//   php sign.php keygen                    prints a new key pair (base64)
//   php sign.php sign <file> <file.sig>    signs with the secret key in $RELEASE_SIGNING_KEY
//   php sign.php verify <file> <file.sig> <public-key>
//
// The secret key lives only in CI secrets (RELEASE_SIGNING_KEY), never in the repository and
// never on the command line. The signature is detached, over the exact bytes of the file, and
// stored as base64 text. The public key is what the updater (task 3.9) will ship with the app.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

if (! function_exists('sodium_crypto_sign_detached')) {
    fwrite(STDERR, "error: the sodium extension is required\n");
    exit(1);
}

function fail(string $message, int $code = 1): never
{
    fwrite(STDERR, "error: {$message}\n");
    exit($code);
}

function decode(string $value, int $length, string $what): string
{
    $raw = base64_decode(trim($value), true);

    if ($raw === false || strlen($raw) !== $length) {
        fail("{$what} must be base64 of {$length} bytes");
    }

    return $raw;
}

$command = $argv[1] ?? '';

switch ($command) {
    case 'keygen':
        $pair = sodium_crypto_sign_keypair();
        echo 'public: '.base64_encode(sodium_crypto_sign_publickey($pair)).PHP_EOL;
        echo 'secret: '.base64_encode(sodium_crypto_sign_secretkey($pair)).PHP_EOL;
        fwrite(STDERR, "Store the secret in the CI secret RELEASE_SIGNING_KEY. Never commit it.\n");
        break;

    case 'sign':
        [$file, $signatureFile] = [$argv[2] ?? '', $argv[3] ?? ''];
        if (! is_file($file) || $signatureFile === '') {
            fail('usage: sign.php sign <file> <file.sig>', 2);
        }

        $secret = decode((string) getenv('RELEASE_SIGNING_KEY'), SODIUM_CRYPTO_SIGN_SECRETKEYBYTES, 'RELEASE_SIGNING_KEY');
        $contents = (string) file_get_contents($file);
        $signature = sodium_crypto_sign_detached($contents, $secret);
        $public = sodium_crypto_sign_publickey_from_secretkey($secret);
        sodium_memzero($secret);

        // Check what was just made against the public half before it is published.
        if (! sodium_crypto_sign_verify_detached($signature, $contents, $public)) {
            fail('the new signature does not verify');
        }

        file_put_contents($signatureFile, base64_encode($signature).PHP_EOL);
        echo 'public key: '.base64_encode($public).PHP_EOL;
        break;

    case 'verify':
        [$file, $signatureFile, $publicKey] = [$argv[2] ?? '', $argv[3] ?? '', $argv[4] ?? ''];
        if (! is_file($file) || ! is_file($signatureFile) || $publicKey === '') {
            fail('usage: sign.php verify <file> <file.sig> <public-key>', 2);
        }

        $signature = decode((string) file_get_contents($signatureFile), SODIUM_CRYPTO_SIGN_BYTES, 'the signature');
        $public = decode($publicKey, SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES, 'the public key');

        if (! sodium_crypto_sign_verify_detached($signature, (string) file_get_contents($file), $public)) {
            fail('signature does not match', 3);
        }

        echo "Signature OK\n";
        break;

    default:
        fail('usage: sign.php keygen | sign <file> <file.sig> | verify <file> <file.sig> <public-key>', 2);
}
