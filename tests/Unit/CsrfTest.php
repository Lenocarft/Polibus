<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testTokenIsGeneratedAndStable(): void
    {
        $token1 = Csrf::token();
        $token2 = Csrf::token();
        $this->assertSame($token1, $token2, 'El token no debe regenerarse en cada llamada.');
        $this->assertSame(64, strlen($token1), 'Se esperan 32 bytes en hexadecimal.');
    }

    public function testVerifyAcceptsMatchingToken(): void
    {
        $token = Csrf::token();
        $this->assertTrue(Csrf::verify($token));
    }

    public function testVerifyRejectsWrongOrMissingToken(): void
    {
        Csrf::token();
        $this->assertFalse(Csrf::verify('token-falso'));
        $this->assertFalse(Csrf::verify(null));
    }

    public function testVerifyRejectsWhenNoSessionTokenExists(): void
    {
        $_SESSION = [];
        $this->assertFalse(Csrf::verify('cualquier-cosa'));
    }
}
