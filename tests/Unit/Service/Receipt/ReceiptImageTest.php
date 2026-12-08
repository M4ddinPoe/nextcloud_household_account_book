<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service\Receipt;

use OCA\HouseholdAccountBook\Exception\InvalidReceiptException;
use OCA\HouseholdAccountBook\Service\Receipt\ReceiptImage;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use PHPUnit\Framework\TestCase;

class ReceiptImageTest extends TestCase {
	use CreatesTranslatingL10n;

	private const ONE_PIXEL_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

	public function testNamesTheExtensionOfAnImage(): void {
		$this->assertSame('png', (new ReceiptImage($this->createTranslatingL10n()))->extensionOf((string)base64_decode(self::ONE_PIXEL_PNG)));
	}

	public function testRejectsContentThatIsNoImage(): void {
		$this->expectException(InvalidReceiptException::class);
		$this->expectExceptionMessage('Please choose a JPEG, PNG or WebP image of the receipt.');

		(new ReceiptImage($this->createTranslatingL10n()))->extensionOf('%PDF-1.7');
	}
}
