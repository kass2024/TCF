<?php

namespace App\Support;

use Illuminate\Hashing\BcryptHasher;

/**
 * Verifies bcrypt passwords and passwords stored by older systems.
 *
 * Laravel rejects a stored password that is not a bcrypt hash with an
 * exception, which turns a client login into a server error. Accounts
 * imported from WordPress can use the portable phpass format or the
 * "$wp" bcrypt format. Those are checked here, and a successful login
 * replaces them with a bcrypt hash.
 */
class CompatibleBcryptHasher extends BcryptHasher
{
    private const ITOA64 = './0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';

    public function check(#[\SensitiveParameter] $value, $hashedValue, array $options = [])
    {
        if (is_null($hashedValue) || strlen((string) $hashedValue) === 0) {
            return false;
        }

        $hashedValue = (string) $hashedValue;
        $value = (string) $value;

        if ($this->isUsingCorrectAlgorithm($hashedValue)) {
            return parent::check($value, $hashedValue, $options);
        }

        if (str_starts_with($hashedValue, '$wp$2y$') || str_starts_with($hashedValue, '$wp$2a$') || str_starts_with($hashedValue, '$wp$2b$')) {
            if (strlen($value) > 4096) {
                return false;
            }

            $prehashed = base64_encode(hash_hmac('sha384', $value, 'wp-sha384', true));

            return password_verify($prehashed, substr($hashedValue, 3));
        }

        if (str_starts_with($hashedValue, '$P$') || str_starts_with($hashedValue, '$H$')) {
            return $this->checkPortableHash($value, $hashedValue);
        }

        $algorithm = password_get_info($hashedValue)['algoName'] ?? 'unknown';
        if ($algorithm !== 'unknown') {
            return password_verify($value, $hashedValue);
        }

        // A password stored without hashing still has to match exactly.
        if (! str_starts_with($hashedValue, '$')) {
            return hash_equals($hashedValue, $value);
        }

        return false;
    }

    public function needsRehash($hashedValue, array $options = [])
    {
        if (! $this->isUsingCorrectAlgorithm((string) $hashedValue)) {
            return true;
        }

        return parent::needsRehash($hashedValue, $options);
    }

    public function isHashed($value)
    {
        $value = (string) $value;

        return (password_get_info($value)['algo'] ?? null) !== null
            || str_starts_with($value, '$wp$')
            || str_starts_with($value, '$P$')
            || str_starts_with($value, '$H$');
    }

    public function verifyConfiguration($value)
    {
        $value = (string) $value;

        if (str_starts_with($value, '$wp$') || str_starts_with($value, '$P$') || str_starts_with($value, '$H$')) {
            return true;
        }

        if (! $this->isUsingCorrectAlgorithm($value) && (password_get_info($value)['algoName'] ?? 'unknown') !== 'unknown') {
            return true;
        }

        return parent::verifyConfiguration($value);
    }

    private function checkPortableHash(string $password, string $hash): bool
    {
        if (strlen($hash) !== 34 || strlen($password) > 4096) {
            return false;
        }

        $countLog2 = strpos(self::ITOA64, $hash[3]);
        if ($countLog2 === false || $countLog2 < 7 || $countLog2 > 30) {
            return false;
        }

        $count = 1 << $countLog2;
        $salt = substr($hash, 4, 8);
        $digest = md5($salt.$password, true);

        do {
            $digest = md5($digest.$password, true);
        } while (--$count);

        return hash_equals($hash, substr($hash, 0, 12).$this->encode64($digest, 16));
    }

    private function encode64(string $input, int $count): string
    {
        $output = '';
        $i = 0;

        do {
            $value = ord($input[$i++]);
            $output .= self::ITOA64[$value & 0x3f];

            if ($i < $count) {
                $value |= ord($input[$i]) << 8;
            }

            $output .= self::ITOA64[($value >> 6) & 0x3f];

            if ($i++ >= $count) {
                break;
            }

            if ($i < $count) {
                $value |= ord($input[$i]) << 16;
            }

            $output .= self::ITOA64[($value >> 12) & 0x3f];

            if ($i++ >= $count) {
                break;
            }

            $output .= self::ITOA64[($value >> 18) & 0x3f];
        } while ($i < $count);

        return $output;
    }
}
