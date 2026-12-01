<?php

namespace Tests\Unit;

use App\Services\FieldEncryptionService;
use RuntimeException;
use Tests\TestCase;

class FieldEncryptionServiceTest extends TestCase
{
    public function test_encrypts_with_unique_iv_and_rejects_tampered_ciphertext(): void
    {
        $svc = app(FieldEncryptionService::class);
        $c1 = $svc->encrypt('020514-01-5678');
        $c2 = $svc->encrypt('020514-01-5678');

        $this->assertNotSame($c1, $c2);
        $this->assertSame('020514-01-5678', $svc->decrypt($c1));

        $this->expectException(RuntimeException::class);
        $svc->decrypt(substr($c1, 0, -4).'AAAA');
    }

    public function test_handles_null_values(): void
    {
        $svc = app(FieldEncryptionService::class);

        $this->assertNull($svc->encrypt(null));
        $this->assertNull($svc->decrypt(null));
    }

    public function test_rejects_tampered_json_tag_and_malformed_payloads(): void
    {
        $svc = app(FieldEncryptionService::class);
        $encrypted = $svc->encrypt('012-3456789');
        $payload = json_decode((string) $encrypted, true, 512, JSON_THROW_ON_ERROR);

        $rawTag = base64_decode($payload['tag'], true);
        $rawTag[0] = chr(ord($rawTag[0]) ^ 0xFF);
        $payload['tag'] = base64_encode($rawTag);
        $tamperedJson = json_encode($payload, JSON_THROW_ON_ERROR);

        $this->expectException(RuntimeException::class);
        $svc->decrypt($tamperedJson);
    }

    public function test_rejects_missing_or_invalid_encryption_key(): void
    {
        config(['security.data_encryption_key' => 'base64:'.base64_encode('too-short')]);

        $svc = app(FieldEncryptionService::class);

        $this->expectException(RuntimeException::class);
        $svc->encrypt('020514-01-5678');
    }

    public function test_masks_id_number_and_phone_safely(): void
    {
        $svc = app(FieldEncryptionService::class);

        $this->assertSame('********1234', $svc->maskIdNumber('020514011234'));
        $this->assertSame('**********5678', $svc->maskIdNumber('020514-01-5678'));
        $this->assertSame('****', $svc->maskIdNumber('1234'));
        $this->assertSame('**', $svc->maskIdNumber('12'));
        $this->assertSame('', $svc->maskIdNumber(''));
        $this->assertSame('', $svc->maskIdNumber(null));

        $this->assertSame('012-***-6789', $svc->maskPhone('012-3456789'));
        $this->assertSame('012-***-6789', $svc->maskPhone('0123456789'));
        $this->assertSame('***45', $svc->maskPhone('12345'));
        $this->assertSame('****', $svc->maskPhone('1234'));
        $this->assertSame('', $svc->maskPhone(''));
        $this->assertSame('', $svc->maskPhone(null));
    }
}
