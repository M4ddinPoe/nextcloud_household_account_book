<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\CategoryMapper;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Exception\InvalidFixedEntryException;
use OCP\IL10N;

class FixedEntryValidator {
	private const MAXIMUM_TITLE_LENGTH = 255;
	private const MAXIMUM_AMOUNT_CENTS = 1_000_000_00;

	public function __construct(
		private MemberMapper $memberMapper,
		private CategoryMapper $categoryMapper,
		private IL10N $l10n,
	) {
	}

	public function validate(int $projectId, FixedEntryInput $input): void {
		$this->validateTitleAndAmount($input);
		$this->validateReferences($projectId, $input);
	}

	private function validateTitleAndAmount(FixedEntryInput $input): void {
		if ($input->title === '' || mb_strlen($input->title) > self::MAXIMUM_TITLE_LENGTH) {
			throw new InvalidFixedEntryException($this->l10n->t('The title must be between 1 and 255 characters long.'));
		}
		if ($input->amountCents <= 0) {
			throw new InvalidFixedEntryException($this->l10n->t('The amount must be greater than zero.'));
		}
		if ($input->amountCents > self::MAXIMUM_AMOUNT_CENTS) {
			throw new InvalidFixedEntryException($this->l10n->t('The amount must not exceed 1,000,000 €.'));
		}
	}

	private function validateReferences(int $projectId, FixedEntryInput $input): void {
		if ($input->memberId !== null && $this->memberMapper->findInProject($input->memberId, $projectId) === null) {
			throw new InvalidFixedEntryException($this->l10n->t('The member does not belong to this household account book.'));
		}
		if ($input->categoryId !== null && $this->categoryMapper->findInProject($input->categoryId, $projectId) === null) {
			throw new InvalidFixedEntryException($this->l10n->t('The category does not exist.'));
		}
	}
}
