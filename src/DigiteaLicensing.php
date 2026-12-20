<?php
declare(strict_types=1);

namespace Digitea\Licensing;

use Digitea\Licensing\Api\RuntimeApi;
use Digitea\Licensing\Configuration;
use Digitea\Licensing\Model\ActivateInput;
use Digitea\Licensing\Model\RuntimeInput;
use Digitea\Licensing\Model\RenewalSessionInput;
use Digitea\Licensing\Model\RenewalStatusInput;
use Digitea\Licensing\ApiException;

final class DigiteaLicensing
{
    private RuntimeApi $api;
    private string $instanceId;

    public function __construct(
        private readonly string $productId,
        string $baseUrl = 'https://api.getdigitea.com',
        ?string $instanceId = null,
        ?InstanceIdStore $instanceStore = null,
        private readonly float $timeout = 10.0,
        private readonly int $retries = 2,
        ?RuntimeApi $api = null,
    ) {
        $parsedUrl = parse_url($baseUrl);
        if ($parsedUrl === false || empty($parsedUrl['host']) || (($parsedUrl['scheme'] ?? '') !== 'https' && !(($parsedUrl['scheme'] ?? '') === 'http' && in_array($parsedUrl['host'] ?? '', ['localhost', '127.0.0.1', '::1'], true)))) {
            throw new \InvalidArgumentException('baseUrl must use HTTPS (HTTP is allowed only for localhost)');
        }
        if ($productId === '' || $timeout <= 0 || $retries < 0) {
            throw new \InvalidArgumentException('Invalid Digitea licensing options');
        }
        $this->instanceId = $instanceId ?? $this->loadInstanceId($instanceStore);
        if ($api !== null) {
            $this->api = $api;
            return;
        }
        $configuration = new Configuration();
        $configuration->setHost(rtrim($baseUrl, '/'))->setTimeout($timeout);
        $this->api = new RuntimeApi(null, $configuration);
    }

    public function activate(string $licenseKey, ?string $instanceId = null, ?string $instanceName = null): mixed
    {
        $input = new ActivateInput([
            'license_key' => $licenseKey,
            'product_id' => $this->productId,
            'instance_id' => $instanceId ?? $this->instanceId,
            'instance_name' => $instanceName,
        ]);
        return $this->call(fn() => $this->api->activateLicense($input));
    }

    public function validate(string $licenseKey, ?string $instanceId = null): mixed
    {
        return $this->call(fn() => $this->api->validateLicense($this->input($licenseKey, $instanceId)));
    }

    public function deactivate(string $licenseKey, ?string $instanceId = null): mixed
    {
        return $this->call(fn() => $this->api->deactivateLicense($this->input($licenseKey, $instanceId)));
    }

    public function createRenewalSession(string $licenseKey, ?string $instanceId = null, ?string $idempotencyKey = null, ?string $returnUrl = null): mixed
    {
        $key = $idempotencyKey ?? ("rnl_" . bin2hex(random_bytes(24)));
        if (!preg_match("/^[A-Za-z0-9][A-Za-z0-9._:-]*$/", $key) || strlen($key) < 8 || strlen($key) > 128) {
            throw new \InvalidArgumentException("idempotencyKey must match the Digitea contract");
        }
        return $this->call(fn() => $this->api->createRenewalSession($key, $this->renewalInput($licenseKey, $instanceId, $returnUrl)));
    }

    public function getRenewalSessionStatus(string $licenseKey, string $renewalSessionId, ?string $instanceId = null): mixed
    {
        $input = new RenewalStatusInput([
            "license_key" => $licenseKey,
            "product_id" => $this->productId,
            "instance_id" => $instanceId ?? $this->instanceId,
            "renewal_session_id" => $renewalSessionId,
        ]);
        return $this->call(fn() => $this->api->getRenewalSessionStatus($input));
    }

    private function renewalInput(string $licenseKey, ?string $instanceId, ?string $returnUrl): RenewalSessionInput
    {
        return new RenewalSessionInput([
            "license_key" => $licenseKey,
            "product_id" => $this->productId,
            "instance_id" => $instanceId ?? $this->instanceId,
            "return_url" => $returnUrl,
        ]);
    }

    private function input(string $licenseKey, ?string $instanceId): RuntimeInput
    {
        return new RuntimeInput([
            'license_key' => $licenseKey,
            'product_id' => $this->productId,
            'instance_id' => $instanceId ?? $this->instanceId,
        ]);
    }

    private function call(callable $operation): mixed
    {
        for ($attempt = 0; $attempt <= $this->retries; $attempt++) {
            try {
                $result = $operation();
                return is_array($result) ? ($result[0] ?? $result) : $result;
            } catch (ApiException $exception) {
                $status = $exception->getCode() ?: null;
                if ($attempt >= $this->retries || !in_array($status, [null, 408, 429, 500, 502, 503, 504], true)) {
                    $body = method_exists($exception, 'getResponseBody') ? $exception->getResponseBody() : null;
                    $payload = is_string($body) ? json_decode($body, true) : null;
                    $error = is_array($payload['error'] ?? null) ? $payload['error'] : [];
                    throw new DigiteaError((string) ($error['code'] ?? ($status === null ? 'NETWORK_ERROR' : 'API_ERROR')), (string) ($error['message'] ?? 'Digitea licensing request failed'), $status, $error['details'] ?? null);
                }
                usleep((int) ($this->retryAfter($exception, $attempt) * 1_000_000));
            } catch (\GuzzleHttp\Exception\GuzzleException $exception) {
                if ($attempt >= $this->retries) {
                    throw new DigiteaError('NETWORK_ERROR', 'Digitea licensing request failed', null);
                }
                usleep((int) (min(60.0, 0.2 * (2 ** $attempt)) * 1_000_000));
            }
        }
        throw new \LogicException('unreachable');
    }

    private function retryAfter(ApiException $exception, int $attempt): float
    {
        $headers = $exception->getResponseHeaders() ?? [];
        foreach ($headers as $name => $values) {
            if (strtolower((string) $name) !== 'retry-after') continue;
            $value = is_array($values) ? ($values[0] ?? null) : $values;
            if (is_numeric($value)) return min(60.0, max(0.0, (float) $value));
            $timestamp = strtotime((string) $value);
            if ($timestamp !== false) return min(60.0, max(0.0, $timestamp - microtime(true)));
        }
        return min(60.0, 0.2 * (2 ** $attempt));
    }

    private function loadInstanceId(?InstanceIdStore $store): string
    {
        $store ??= new FileInstanceIdStore((getenv('DIGITEA_INSTANCE_FILE') ?: sys_get_temp_dir() . '/digitea-instance-id'));
        $existing = $store->load();
        if ($existing !== null) return $existing;
        $value = 'inst_' . bin2hex(random_bytes(24));
        $store->save($value);
        return $value;
    }
}
