<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

// nextcloud/ocp lets IRootFolder extend this server-internal interface; without a Nextcloud server it is missing.
if (!interface_exists(\OC\Hooks\Emitter::class)) {
	require_once __DIR__ . '/stubs/HooksEmitter.php';
}
