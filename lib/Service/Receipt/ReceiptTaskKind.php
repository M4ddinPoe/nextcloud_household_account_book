<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Receipt;

use OCP\TaskProcessing\TaskTypes\AnalyzeImages;
use OCP\TaskProcessing\TaskTypes\ImageToTextOpticalCharacterRecognition;

/**
 * Nextcloud AI task types that can read a receipt, the better one first.
 */
enum ReceiptTaskKind: string {
	case ImageAnalysis = AnalyzeImages::ID;
	case TextRecognition = ImageToTextOpticalCharacterRecognition::ID;

	public const IMAGE_ANALYSIS_QUESTION = 'The image shows a shop receipt. Answer only with JSON of the form '
		. '{"date": "YYYY-MM-DD", "total": "12.34", "merchant": "Name of the shop"}. '
		. 'total is the final amount that was paid. Use null for every value you cannot read.';

	/**
	 * @return array<string, mixed> task input for the receipt image
	 */
	public function input(int $imageFileId): array {
		return match ($this) {
			self::ImageAnalysis => ['images' => [$imageFileId], 'input' => self::IMAGE_ANALYSIS_QUESTION],
			self::TextRecognition => ['input' => [$imageFileId]],
		};
	}

	/**
	 * @param array<string, mixed> $input task input
	 * @return list<int> ids of the image files in the input
	 */
	public function imageFileIds(array $input): array {
		$fileIds = $input[$this === self::ImageAnalysis ? 'images' : 'input'] ?? [];
		return is_array($fileIds) ? array_values(array_map(intval(...), $fileIds)) : [];
	}
}
