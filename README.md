[![Latest Stable Version](https://poser.pugx.org/delboy1978uk/bone-paseto/v/stable)](https://packagist.org/packages/delboy1978uk/bone-paseto) [![Total Downloads](https://poser.pugx.org/delboy1978uk/bone-paseto/downloads)](https://packagist.org/packages/delboy1978uk/bone-paseto) [![Latest Unstable Version](https://poser.pugx.org/delboy1978uk/bone-paseto/v/unstable)](https://packagist.org/packages/delboy1978uk/bone-paseto) [![License](https://poser.pugx.org/delboy1978uk/bone-paseto/license)](https://packagist.org/packages/delboy1978uk/bone-paseto)<br />
![build status](https://github.com/delboy1978uk/bone-paseto/actions/workflows/master.yml/badge.svg) [![Code Coverage](https://scrutinizer-ci.com/g/delboy1978uk/bone-paseto/badges/coverage.png?b=master)](https://scrutinizer-ci.com/g/delboy1978uk/bone-paseto/?branch=master) [![Scrutinizer Code Quality](https://scrutinizer-ci.com/g/delboy1978uk/bone-paseto/badges/quality-score.png?b=master)](https://scrutinizer-ci.com/g/delboy1978uk/bone-paseto/?branch=master)<br />

# bone-paseto
Platform agnostic security tokens for Bone Framework
## installation
Use Composer
```
composer require delboy1978uk/bone-paseto
```
Simply add to the `config/packages.php`
```php
<?php

// use statements here
use Bone\Paseto\PasetoPackage;

return [
    'packages' => [
        // packages here...,
        PasetoPackage::class,
    ],
    // ...
];
```
and add a `config/` folder setting for `bone-paseto` with a `sharedKey` of exactly 32 bytes, generated with `vendor/bin/bone paseto:key` (below)
```php
<?php

return [
    'bone-paseto' => [
        'sharedKey' => $_ENV['PASETO_SHARED_KEY'] ?? null, // or paste the generated key; never reuse one from an example
    ],
];
```
The default settings ship the placeholder `change-me`, which is not a usable key. If the key is missing, empty, still the placeholder or not exactly 32 bytes, the package throws an `InvalidArgumentException` saying which, with the length it found (never the key itself).
## Generating the shared key
Run:
```
vendor/bin/bone paseto:key
```
This prints a random 32-character key. Use the output as your `sharedKey` in `config/bone-paseto.php`.

When the package is installed with Bone's post-install command (`vendor/bin/bone packages:post-install Bone\\Paseto\\PasetoPackage`), it writes a freshly generated key into `config/bone-paseto.php` in place of the `change-me` placeholder. It never replaces a key that is already set (that would invalidate every token), and leaves a key read from the environment (`$_ENV[…]`, `getenv(…)`) alone, printing how to generate one instead.
## usage
In your package class, you can call the  service from the container and pass it into your controller or other classes.
```php
$service = $c->get(Bone\Paseto\PasetoService::class);
```
### encrypting and decrypting tokens
To encrypt a token, pass in the array of data and a string representation of a `TimeInterval` such as `P01D`.
```php
$token = $this->paseto->encryptToken(['testing' => 123], 'P07D');
echo $token;
```
which will output
```
v2.local.c_0Nhh-hNPj5PYfZSANhI5TbJAD7MbEwxX8xBZcR1hzhtBOcAmtdTHdRKCTPGioxR0Qa8Bzs1f0xw1BsGgr2mjb6RjnECYTMXHFNbF5q86lkvqWqOxRPYIc
```
To decrypt a token, just pass it in!
```php
$token = $this->paseto->decryptToken($bigLongTokenStringHere);
var_dump($token->getClaims());
```
```
array (size=2)
  'testing' => int 123
  'exp' => string '2020-12-27T07:46:22+00:00' (length=25)
```
