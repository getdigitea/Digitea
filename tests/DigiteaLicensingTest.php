<?php
declare(strict_types=1);

namespace Digitea\Licensing\Tests;

use Digitea\Licensing\DigiteaLicensing;
use Digitea\Licensing\Api\RuntimeApi;
use Digitea\Licensing\Model\RenewalSessionInput;
use Digitea\Licensing\Configuration;
use Digitea\Licensing\DigiteaError;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Exception\ConnectException;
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

    public function testRuntimeHttpContract(): void
    {
        $expiry = '2026-12-31T23:59:59.000Z';
        $responses = [
            ['valid' => true, 'status' => 'ACTIVE', 'expiresAt' => $expiry, 'activation' => ['publicId' => 'act_example123', 'activatedAt' => $expiry], 'activeActivations' => 1, 'activationLimit' => 3, 'idempotent' => false],
            ['valid' => true, 'status' => 'ACTIVE', 'expiresAt' => $expiry, 'renewable' => true],
            ['valid' => true, 'status' => 'DEACTIVATED', 'activeActivations' => 0, 'activationLimit' => 3, 'idempotent' => false],
            ['renewalSessionId' => 'lrn_example123', 'checkoutUrl' => 'https://checkout.example.test/session', 'amount' => 1000, 'currency' => 'XOF', 'currentExpiresAt' => $expiry, 'durationDays' => 30, 'sessionExpiresAt' => $expiry],
            ['renewalSessionId' => 'lrn_example123', 'status' => 'PENDING', 'sessionExpiresAt' => $expiry, 'paidAt' => null, 'newExpiresAt' => null],
        ];
        $httpResponses = [];
        foreach ($responses as $index => $body) {
            $httpResponses[] = new Response($index === 3 ? 201 : 200, ['Content-Type' => 'application/json'], json_encode($body));
        }
        $httpResponses[] = new Response(403, ['Content-Type' => 'application/json'], '{"error":{"code":"LICENSE_REVOKED","message":"Revoked"}}');
        $mock = new MockHandler($httpResponses);
        $history = [];
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));
        $config = (new Configuration())->setHost('https://example.test');
        $api = new RuntimeApi(new Client(['handler' => $stack]), $config);
        $client = new DigiteaLicensing('prd_example123', 'https://example.test', 'device-test', null, 1.0, 0, $api);
        $key = 'dgt_lic_lic_' . str_repeat('a', 20) . '_' . str_repeat('b', 43);
        self::assertNotNull($client->activate($key));
        self::assertNotNull($client->validate($key));
        self::assertNotNull($client->deactivate($key));
        self::assertNotNull($client->createRenewalSession($key, null, 'renewal-123', 'https://example.test/return'));
        self::assertNotNull($client->getRenewalSessionStatus($key, 'lrn_example123'));
        try {
            $client->validate($key);
            self::fail('Expected revoked error');
        } catch (DigiteaError $error) {
            self::assertSame('LICENSE_REVOKED', $error->errorCode);
        }
        self::assertCount(6, $history);
        self::assertSame('/v1/licenses/validate', $history[1]['request']->getUri()->getPath());
        self::assertSame('renewal-123', $history[3]['request']->getHeaderLine('Idempotency-Key'));
        self::assertSame('https://example.test/return', json_decode((string) $history[3]['request']->getBody(), true)['returnUrl']);
    }

    public function testNetworkFailureReturnsStableError(): void
    {
        $handler = new MockHandler([new ConnectException('Connection refused', new Request('POST', 'https://example.test/v1/licenses/validate'))]);
        $api = new RuntimeApi(new Client(['handler' => HandlerStack::create($handler)]), (new Configuration())->setHost('https://example.test'));
        $client = new DigiteaLicensing('prd_example123', 'https://example.test', 'device-test', null, 1.0, 0, $api);
        try {
            $client->validate('dgt_lic_example');
            self::fail('Expected network error');
        } catch (DigiteaError $error) {
            self::assertSame('NETWORK_ERROR', $error->errorCode);
            self::assertStringNotContainsString('dgt_lic_example', $error->getMessage());
        }
    }
}
