<?php

namespace App\Support;

use App\Support\Sqids\PurePhpMath;
use Sqids\Math\MathInterface;
use Sqids\Sqids;

class SqidCodec
{
    private static ?Sqids $instance = null;

    public static function instance(): Sqids
    {
        if (self::$instance instanceof Sqids) {
            return self::$instance;
        }

        $alphabet = (string) config('sqids.alphabet', Sqids::DEFAULT_ALPHABET);
        $minLength = (int) config('sqids.min_length', 8);

        if (extension_loaded('gmp') || extension_loaded('bcmath')) {
            self::$instance = new Sqids($alphabet, $minLength);

            return self::$instance;
        }

        self::$instance = new class($alphabet, $minLength) extends Sqids
        {
            protected function getMathExtension(): MathInterface
            {
                return new PurePhpMath;
            }
        };

        return self::$instance;
    }

    public static function encode(int $id): string
    {
        if ($id < 0) {
            throw new \InvalidArgumentException('Sqid ID tidak boleh bernilai negatif.');
        }

        return self::instance()->encode([$id]);
    }

    public static function decode(mixed $value): ?int
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $sqids = self::instance();
        $decoded = $sqids->decode($value);

        if (count($decoded) !== 1) {
            return null;
        }

        $id = $decoded[0];

        if (! is_int($id) || $id <= 0) {
            return null;
        }

        // Pastikan hasil encode ulang sama persis (canonical) agar string acak tidak lolos.
        if ($sqids->encode([$id]) !== $value) {
            return null;
        }

        return $id;
    }

    /**
     * Encode integer ID ke SQID apabila bernilai positif, atau kembalikan null.
     */
    public static function encodeNullable(mixed $id): ?string
    {
        if (! is_numeric($id) || (int) $id <= 0) {
            return null;
        }

        return self::encode((int) $id);
    }

    /**
     * Decode daftar nilai SQID menjadi daftar integer ID yang valid.
     *
     * @param  iterable<int|string, mixed>  $values
     * @return array<int, int>
     */
    public static function decodeArray(iterable $values): array
    {
        $ids = [];

        foreach ($values as $value) {
            $decoded = self::decode($value);
            if ($decoded !== null) {
                $ids[] = $decoded;
            }
        }

        return array_values(array_unique($ids));
    }

    public static function reset(): void
    {
        self::$instance = null;
    }
}
