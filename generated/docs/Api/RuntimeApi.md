# Digitea\Licensing\RuntimeApi

For installed customer software.

All URIs are relative to https://api.getdigitea.com, except if the operation defines another base path.

| Method                                                                 | HTTP request                                 | Description                                       |
| ---------------------------------------------------------------------- | -------------------------------------------- | ------------------------------------------------- |
| [**activateLicense()**](RuntimeApi.md#activateLicense)                 | **POST** /v1/licenses/activate               | Activate one stable instance                      |
| [**createRenewalSession()**](RuntimeApi.md#createRenewalSession)       | **POST** /v1/licenses/renewal-session        | Create a limited-license renewal checkout session |
| [**deactivateLicense()**](RuntimeApi.md#deactivateLicense)             | **POST** /v1/licenses/deactivate             | Deactivate one instance                           |
| [**getRenewalSessionStatus()**](RuntimeApi.md#getRenewalSessionStatus) | **POST** /v1/licenses/renewal-session/status | Read a renewal session status                     |
| [**validateLicense()**](RuntimeApi.md#validateLicense)                 | **POST** /v1/licenses/validate               | Validate an activated instance                    |

## `activateLicense()`

```php
activateLicense($activate_input): \Digitea\Licensing\Model\ActivationResult
```

Activate one stable instance

Idempotent for an already active license/instance pair. No hardware fingerprint is required.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');



$apiInstance = new Digitea\Licensing\Api\RuntimeApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client()
);
$activate_input = {"licenseKey":"dgt_lic_lic_abcdefghijklmnopqrst_sssssssssssssssssssssssssssssssssssssssssss","productId":"prd_abc123","instanceId":"app-generated-stable-id","instanceName":"PC principal"}; // \Digitea\Licensing\Model\ActivateInput

try {
    $result = $apiInstance->activateLicense($activate_input);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling RuntimeApi->activateLicense: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name               | Type                                                                    | Description | Notes |
| ------------------ | ----------------------------------------------------------------------- | ----------- | ----- |
| **activate_input** | [**\Digitea\Licensing\Model\ActivateInput**](../Model/ActivateInput.md) |             |       |

### Return type

[**\Digitea\Licensing\Model\ActivationResult**](../Model/ActivationResult.md)

### Authorization

No authorization required

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `createRenewalSession()`

```php
createRenewalSession($idempotency_key, $renewal_session_input): \Digitea\Licensing\Model\RenewalSessionResult
```

Create a limited-license renewal checkout session

Requires an active instance. Perpetual, suspended and revoked licenses cannot open a renewal session. Expired limited licenses remain renewable when the vendor allows it. Payment confirmation is server-side and never inferred from the browser redirect.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');



$apiInstance = new Digitea\Licensing\Api\RuntimeApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client()
);
$idempotency_key = 'idempotency_key_example'; // string | Stable key for one logical renewal-session creation. Reuse the same value for retries.
$renewal_session_input = {"licenseKey":"dgt_lic_example_redacted","productId":"prd_demo123456","instanceId":"persistent-installation-id","returnUrl":"https://software.example.com/license-renewal"}; // \Digitea\Licensing\Model\RenewalSessionInput

try {
    $result = $apiInstance->createRenewalSession($idempotency_key, $renewal_session_input);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling RuntimeApi->createRenewalSession: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name                      | Type                                                                                | Description                                                                            | Notes |
| ------------------------- | ----------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------- | ----- |
| **idempotency_key**       | **string**                                                                          | Stable key for one logical renewal-session creation. Reuse the same value for retries. |       |
| **renewal_session_input** | [**\Digitea\Licensing\Model\RenewalSessionInput**](../Model/RenewalSessionInput.md) |                                                                                        |       |

### Return type

[**\Digitea\Licensing\Model\RenewalSessionResult**](../Model/RenewalSessionResult.md)

### Authorization

No authorization required

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `deactivateLicense()`

```php
deactivateLicense($runtime_input): \Digitea\Licensing\Model\DeactivationResult
```

Deactivate one instance

Idempotent after the first successful deactivation.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');



$apiInstance = new Digitea\Licensing\Api\RuntimeApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client()
);
$runtime_input = new \Digitea\Licensing\Model\RuntimeInput(); // \Digitea\Licensing\Model\RuntimeInput

try {
    $result = $apiInstance->deactivateLicense($runtime_input);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling RuntimeApi->deactivateLicense: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name              | Type                                                                  | Description | Notes |
| ----------------- | --------------------------------------------------------------------- | ----------- | ----- |
| **runtime_input** | [**\Digitea\Licensing\Model\RuntimeInput**](../Model/RuntimeInput.md) |             |       |

### Return type

[**\Digitea\Licensing\Model\DeactivationResult**](../Model/DeactivationResult.md)

### Authorization

No authorization required

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `getRenewalSessionStatus()`

```php
getRenewalSessionStatus($renewal_status_input): \Digitea\Licensing\Model\RenewalStatusResult
```

Read a renewal session status

Read-only status lookup for a renewal session. Payment confirmation is server-side and must not be inferred from a browser redirect. An expired pending session is returned as CANCELLED.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');



$apiInstance = new Digitea\Licensing\Api\RuntimeApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client()
);
$renewal_status_input = {"licenseKey":"dgt_lic_example_redacted","productId":"prd_demo123456","instanceId":"persistent-installation-id","renewalSessionId":"lrn_example123"}; // \Digitea\Licensing\Model\RenewalStatusInput

try {
    $result = $apiInstance->getRenewalSessionStatus($renewal_status_input);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling RuntimeApi->getRenewalSessionStatus: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name                     | Type                                                                              | Description | Notes |
| ------------------------ | --------------------------------------------------------------------------------- | ----------- | ----- |
| **renewal_status_input** | [**\Digitea\Licensing\Model\RenewalStatusInput**](../Model/RenewalStatusInput.md) |             |       |

### Return type

[**\Digitea\Licensing\Model\RenewalStatusResult**](../Model/RenewalStatusResult.md)

### Authorization

No authorization required

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `validateLicense()`

```php
validateLicense($runtime_input): \Digitea\Licensing\Model\ValidationResult
```

Validate an activated instance

Redis-first and read-only on a valid cache hit. It never emits a webhook and does not grant an offline grace period.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');



$apiInstance = new Digitea\Licensing\Api\RuntimeApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client()
);
$runtime_input = {"licenseKey":"dgt_lic_lic_abcdefghijklmnopqrst_sssssssssssssssssssssssssssssssssssssssssss","productId":"prd_abc123","instanceId":"app-generated-stable-id"}; // \Digitea\Licensing\Model\RuntimeInput

try {
    $result = $apiInstance->validateLicense($runtime_input);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling RuntimeApi->validateLicense: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name              | Type                                                                  | Description | Notes |
| ----------------- | --------------------------------------------------------------------- | ----------- | ----- |
| **runtime_input** | [**\Digitea\Licensing\Model\RuntimeInput**](../Model/RuntimeInput.md) |             |       |

### Return type

[**\Digitea\Licensing\Model\ValidationResult**](../Model/ValidationResult.md)

### Authorization

No authorization required

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)
