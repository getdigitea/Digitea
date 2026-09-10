# Digitea Licensing PHP SDK

Official PHP client for the Digitea Runtime Licensing API.

The handwritten facade is stable; the OpenAPI transport under generated/ is regenerated from the canonical Digitea contract.

    $client = new Digitea\Licensing\DigiteaLicensing('prd_example123');
    $result = $client->activate('dgt_lic_example', 'stable-id');

Renewal sessions generate an Idempotency-Key automatically. Pass the same third argument when retrying one logical operation.

## Installation

    composer require digitea/licensing

Repository: https://github.com/Juste-Nick/Digitea
