<?php

namespace Tests\Unit;

use App\Models\User;
use App\Support\MyanmarNrc;
use Tests\TestCase;

class MyanmarNrcTest extends TestCase
{
    public function test_reference_data_covers_the_verified_regions_townships_and_types(): void
    {
        $reference = MyanmarNrc::referenceData();

        $this->assertCount(14, $reference['regions']);
        $this->assertCount(429, array_merge(...array_values($reference['townships'])));
        $this->assertSame(['E', 'M', 'N', 'P'], collect($reference['types'])->pluck('code')->sort()->values()->all());
    }

    public function test_canonicalization_normalizes_codes_and_preserves_leading_zeroes(): void
    {
        $this->assertSame(
            '10/ThaHtaNa(N)000017',
            MyanmarNrc::canonicalize(' 10 / thahTana (n) ၀၀၀၀၁၇ '),
        );
    }

    public function test_canonicalization_rejects_unknown_region_township_type_and_serial_length(): void
    {
        $this->assertNull(MyanmarNrc::canonicalize('99/NotA(N)123456'));
        $this->assertNull(MyanmarNrc::canonicalize('10/MaKaNa(N)123456'));
        $this->assertNull(MyanmarNrc::canonicalize('10/ThaHtaNa(X)123456'));
        $this->assertNull(MyanmarNrc::canonicalize('10/ThaHtaNa(N)12345'));
    }

    public function test_fingerprint_is_a_deterministic_fixed_length_digest(): void
    {
        $nrc = '10/ThaHtaNa(N)000017';
        $fingerprint = MyanmarNrc::fingerprint($nrc);

        $this->assertSame($fingerprint, MyanmarNrc::fingerprint($nrc));
        $this->assertMatchesRegularExpression('/\A[a-f0-9]{64}\z/', $fingerprint);
        $this->assertNotSame($nrc, $fingerprint);
    }

    public function test_user_nrc_is_encrypted_and_hidden_from_serialized_output(): void
    {
        $nrc = '10/ThaHtaNa(N)000017';
        $user = new User();
        $user->nrc = $nrc;
        $user->nrc_fingerprint = MyanmarNrc::fingerprint($nrc);
        $user->date_of_birth = '1990-01-02';

        $this->assertSame($nrc, $user->nrc);
        $this->assertNotSame($nrc, $user->getAttributes()['nrc']);
        $this->assertArrayNotHasKey('nrc', $user->toArray());
        $this->assertArrayNotHasKey('nrc_fingerprint', $user->toArray());
        $this->assertArrayNotHasKey('date_of_birth', $user->toArray());
    }

    public function test_full_name_accessor_joins_first_and_optional_last_name(): void
    {
        $user = new User(['first_name' => 'Ada', 'last_name' => 'Lovelace']);
        $singleName = new User(['first_name' => 'Ada']);

        $this->assertSame('Ada Lovelace', $user->full_name);
        $this->assertSame('Ada', $singleName->full_name);
    }
}
