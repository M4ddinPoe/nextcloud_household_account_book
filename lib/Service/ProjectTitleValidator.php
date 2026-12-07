<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Exception\InvalidProjectException;
use OCP\IL10N;

class ProjectTitleValidator {
	private const MAXIMUM_TITLE_LENGTH = 255;

	public function __construct(
		private IL10N $l10n,
	) {
	}

	/**
	 * @return string the trimmed title
	 */
	public function validate(string $title): string {
		$trimmedTitle = trim($title);
		if ($trimmedTitle === '' || mb_strlen($trimmedTitle) > self::MAXIMUM_TITLE_LENGTH) {
			throw new InvalidProjectException($this->l10n->t('The title must be between 1 and 255 characters long.'));
		}
		return $trimmedTitle;
	}
}
