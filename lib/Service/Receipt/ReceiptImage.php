<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Receipt;

use OCA\HouseholdAccountBook\Exception\InvalidReceiptException;
use OCP\IL10N;

/**
 * Checks that uploaded receipt content is an image a Nextcloud AI task can read.
 */
class ReceiptImage {
	private const EXTENSIONS_BY_MIME_TYPE = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

	public function __construct(
		private IL10N $l10n,
	) {
	}

	/**
	 * @return string file extension that matches the image type
	 */
	public function extensionOf(string $content): string {
		$mimeType = (string)(new \finfo(FILEINFO_MIME_TYPE))->buffer($content);
		return self::EXTENSIONS_BY_MIME_TYPE[$mimeType]
			?? throw new InvalidReceiptException($this->l10n->t('Please choose a JPEG, PNG or WebP image of the receipt.'));
	}
}
