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
		private ExpenseShareValidator $shareValidator,
		private IL10N $l10n,
	) {
	}

	public function validate(int $projectId, FixedEntryInput $input): void {
		$this->validateTitleAndAmount($input);
		$this->validateReferences($projectId, $input);
		$this->validateShares($projectId, $input);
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
		if ($input->payerMemberId !== null && $this->memberMapper->findInProject($input->payerMemberId, $projectId) === null) {
			throw new InvalidFixedEntryException($this->l10n->t('The member does not belong to this household account book.'));
		}
		if ($input->categoryId !== null && $this->categoryMapper->findInProject($input->categoryId, $projectId) === null) {
			throw new InvalidFixedEntryException($this->l10n->t('The category does not exist.'));
		}
	}

	private function validateShares(int $projectId, FixedEntryInput $input): void {
		if (!$input->type->isExpense()) {
			return;
		}
		if ($input->splitMode === null) {
			throw new InvalidFixedEntryException($this->l10n->t('Unknown split mode: %s', ['']));
		}
		$this->shareValidator->validate($projectId, $input->splitMode, $input->shares);
	}
}
