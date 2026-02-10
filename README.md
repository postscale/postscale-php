# Postscale PHP SDK

Official PHP SDK for the [Postscale](https://postscale.io) email API.

## Installation

```bash
composer require postscale/postscale-php
```

## Usage

```php
<?php

use Postscale\Client;

$client = new Client('ps_live_your_api_key');

$result = $client->emails->send([
    'from' => 'hello@yourapp.com',
    'to' => 'user@example.com',
    'subject' => 'Welcome!',
    'html' => '<h1>Hello World</h1>',
]);

echo "Email sent: " . $result->id;
```

## Configuration

```php
$client = new Client('ps_live_your_api_key', [
    'base_url' => 'https://api.postscale.io', // default
    'timeout'  => 30,                          // default: 30s
    'retries'  => 3,                           // default
    'debug'    => false,                       // default
]);
```

| Option | Description | Default |
|--------|-------------|---------|
| `apiKey` | Your Postscale API key | Required |
| `base_url` | API base URL | `https://api.postscale.io` |
| `timeout` | Request timeout in seconds | `30` |
| `retries` | Number of retry attempts | `3` |
| `debug` | Enable debug logging | `false` |

## API Reference

### Emails

```php
$client->emails->send([...]);
$client->emails->get($emailId);
$client->emails->list($params);
```

### Domains

```php
$client->domains->create(['name' => '...']);
$client->domains->get($domainId);
$client->domains->list();
$client->domains->verify($domainId);
$client->domains->delete($domainId);
```

### Templates

```php
$client->templates->create(['name' => '...', 'subject' => '...', 'html' => '...']);
$client->templates->get($templateId);
$client->templates->list();
$client->templates->update($templateId, [...]);
$client->templates->delete($templateId);
```

### Webhooks

```php
$client->webhooks->create(['url' => '...', 'events' => [...]]);
$client->webhooks->get($webhookId);
$client->webhooks->list();
$client->webhooks->delete($webhookId);
```

## Requirements

- PHP >= 8.1
- ext-curl
- ext-json

## License

MIT
