<?php

declare(strict_types=1);

/**
 * Psalm stub: nextcloud/ocp references this server-internal class in OCSController's docblocks.
 */

namespace OC\AppFramework\OCS;

use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Response;

/**
 * @template S of Http::STATUS_*
 * @template H of array<string, mixed>
 * @template-extends Response<Http::STATUS_*, array<string, mixed>>
 */
abstract class BaseResponse extends Response {
}
