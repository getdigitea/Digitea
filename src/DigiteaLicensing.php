<?php
declare(strict_types=1);

namespace Digitea\Licensing;

use DigiteaLicensing\Api\RuntimeApi;
use DigiteaLicensing\Configuration;
use DigiteaLicensing\Model\ActivateInput;
use DigiteaLicensing\Model\RuntimeInput;
use DigiteaLicensing\ApiException;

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
        if ($productId === '' || $timeout <= 0 || $retries < 0) {
            throw new \InvalidArgumentException('Invalid Digitea licensing options');
        }
        $this->instanceId = $instanceId ?? $this->loadInstanceId($instanceStore);
        if ($api !== null) {
            $this->api = $api;
            return;
        }
        $configuration = new Configuration();
        $configuration->setHost(rtrim($baseUrl, '/'));
        $this->api = new RuntimeApi($configuration);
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
                if ($attempt >= $this->retries || !in_array($status, [408, 429, 500, 502, 503, 504], true)) {
                    $body = method_exists($exception, 'getResponseBody') ? $exception->getResponseBody() : null;
                    $payload = is_string($body) ? json_decode($body, true) : null;
                    $error = is_array($payload['error'] ?? null) ? $payload['error'] : [];
                    throw new DigiteaError((string) ($error['code'] ?? 'API_ERROR'), (string) ($error['message'] ?? $exception->getMessage()), $status, $error['details'] ?? null);
                }
                usleep((int) (200000 * (2 ** $attempt)));
            }
        }
        throw new \LogicException('unreachable');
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
