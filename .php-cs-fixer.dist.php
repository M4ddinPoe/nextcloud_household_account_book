<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use Nextcloud\CodingStandard\Config;

$config = new Config();
$config->setUnsupportedPhpVersionAllowed(true);
$config
	->getFinder()
	->in([__DIR__ . '/appinfo', __DIR__ . '/lib', __DIR__ . '/templates', __DIR__ . '/tests']);

return $config;
