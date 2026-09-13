<?php
declare(strict_types=1);

namespace Digitea\Licensing\Tests;

use Digitea\Licensing\DigiteaLicensing;
use DigiteaLicensing\Api\RuntimeApi;
use DigiteaLicensing\Model\RenewalSessionInput;
use PHPUnit\Framework\TestCase;

final class DigiteaLicensingTest extends TestCase
{
    public function testRenewalUsesTheProvidedIdempotencyKey(): void
    {
        $api = $this->createMock(RuntimeApi::class);
        $api->expects(self::once())
            ->method('createRenewalSession')
            ->with('renewal-123', self::isInstanceOf(RenewalSessionInput::class))
            ->willReturn('session');

        $client = new DigiteaLicensing(
            'prd_example123',
            'https://api.getdigitea.com',
            'stable-id',
            null,
            1.0,
            0,
            $api,
        );

        self::assertSame('session', $client->createRenewalSession('dgt_lic_example', null, 'renewal-123'));
    }
}
