<?php

namespace App\Support;

use App\Models\User;
use RuntimeException;

final class MyanmarNrc
{
    /**
     * @var array{
     *     regions: list<array{code: string, en: string, mm: string}>,
     *     townships: array<string, list<array{code: string, mm: string}>>,
     *     types: list<array{code: string, mm: string, label: string, labelMm: string}>
     * }|null
     */
    private static ?array $reference = null;

    public static function referenceData(): array
    {
        if (self::$reference === null) {
            $contents = file_get_contents(resource_path('data/myanmar-nrc-reference.json'));

            if ($contents === false) {
                throw new RuntimeException('The local NRC reference data could not be read.');
            }

            self::$reference = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        }

        return self::$reference;
    }

    public static function canonicalize(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = strtr(trim($value), [
            '၀' => '0',
            '၁' => '1',
            '၂' => '2',
            '၃' => '3',
            '၄' => '4',
            '၅' => '5',
            '၆' => '6',
            '၇' => '7',
            '၈' => '8',
            '၉' => '9',
        ]);
        $value = preg_replace('/\s+/u', '', $value);

        if (! is_string($value)
            || ! preg_match('/\A([0-9]{1,2})\/([A-Za-z0-9]+)\(([NEPM])\)([0-9]{6})\z/i', $value, $matches)) {
            return null;
        }

        $regionCode = ltrim($matches[1], '0');
        $regionCode = $regionCode === '' ? '0' : $regionCode;
        $reference = self::referenceData();
        $regionCodes = array_column($reference['regions'], 'code');
        $typeCode = strtoupper($matches[3]);

        if (! in_array($regionCode, $regionCodes, true)
            || ! in_array($typeCode, array_column($reference['types'], 'code'), true)) {
            return null;
        }

        $townshipCode = null;

        foreach ($reference['townships'][$regionCode] ?? [] as $township) {
            if (strcasecmp($township['code'], $matches[2]) === 0) {
                $townshipCode = $township['code'];
                break;
            }
        }

        if ($townshipCode === null) {
            return null;
        }

        return $regionCode.'/'.$townshipCode.'('.$typeCode.')'.$matches[4];
    }

    public static function fingerprint(string $canonicalNrc): string
    {
        $encryptionKey = app('encrypter')->getKey();
        $fingerprintKey = hash_hmac('sha256', 'agrimarket:user-nrc-fingerprint:v1', $encryptionKey, true);

        return hash_hmac('sha256', $canonicalNrc, $fingerprintKey);
    }

    public static function isAssignedToAnotherUser(string $canonicalNrc, ?int $exceptUserId = null): bool
    {
        return User::query()->where('nrc_fingerprint', self::fingerprint($canonicalNrc))
            ->when($exceptUserId, fn ($query) => $query->where('id', '<>', $exceptUserId))
            ->exists();
    }
}
