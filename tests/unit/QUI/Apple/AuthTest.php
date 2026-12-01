<?php

namespace QUI\Apple;

use PHPUnit\Framework\TestCase;
use QUI\Apple\Controls\Button;
use ReflectionMethod;

class AuthTest extends TestCase
{
    public function testIsSecondaryAuthenticationReturnsFalse(): void
    {
        $auth = new Auth();
        $this->assertFalse($auth->isSecondaryAuthentication());
    }

    public function testGetIconReturnsAppleIconClass(): void
    {
        $auth = new Auth();
        $this->assertSame('fa fa-brands fa-apple', $auth->getIcon());
    }

    public function testGetLoginControlReturnsAppleButton(): void
    {
        $control = Auth::getLoginControl();
        $this->assertInstanceOf(Button::class, $control);
    }

    public function testLoginContentSecurityPolicySourcesAllowAppleSdk(): void
    {
        self::assertSame(
            [
                'script-src' => ['https://appleid.cdn-apple.com/appleauth/static/jsapi/appleid/1/en_US/appleid.auth.js']
            ],
            Auth::getLoginContentSecurityPolicySources()
        );
    }

    public function testAuthDeclaresBooleanResult(): void
    {
        $returnType = (new ReflectionMethod(Auth::class, 'auth'))->getReturnType();

        $this->assertNotNull($returnType);
        $this->assertSame('bool', $returnType->getName());
    }
}
