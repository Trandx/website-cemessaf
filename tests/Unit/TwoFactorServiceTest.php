<?php

namespace Tests\Unit;

use App\Services\TwoFactorService;
use Tests\TestCase;

class TwoFactorServiceTest extends TestCase
{
    public function test_rfc6238_reference_vector(): void
    {
        // RFC 6238, annexe B : clé ASCII « 12345678901234567890 », T = 59 s → 94287082 (8 chiffres) ⇒ 287082 sur 6 chiffres.
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
        $this->assertSame('287082', (new TwoFactorService)->codeAt($secret, 59));
    }

    public function test_verify_accepts_current_code_once(): void
    {
        $tfa = new TwoFactorService;
        $secret = $tfa->generateSecret();
        $code = $tfa->codeAt($secret, time());

        $this->assertTrue($tfa->verify($secret, $code, 'test'));
        $this->assertFalse($tfa->verify($secret, $code, 'test'), 'Un code déjà utilisé doit être refusé (rejeu).');
        $this->assertFalse($tfa->verify($secret, '000000x'));
    }
}
