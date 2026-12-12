<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\CategoryMapper;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Exception\InvalidExpenseException;
use OCP\IL10N;

class ExpenseValidator {
	private const MAXIMUM_TITLE_LENGTH = 255;
	private const MAXIMUM_AMOUNT_CENTS = 1_000_000_00;

	public function __construct(
		private MemberMapper $memberMapper,
		private CategoryMapper $categoryMapper,
		private ExpenseShareValidator $shareValidator,
		private IL10N $l10n,
	) {
	}

	public function validate(int $projectId, ExpenseInput $input): void {
		$this->validateTitleAndAmount($input);
		$this->validateReferences($projectId, $input);
		$this->shareValidator->validate($projectId, $input->splitMode, $input->shares);
	}

	private function validateTitleAndAmount(ExpenseInput $input): void {
		if ($input->title === '' || mb_strlen($input->title) > self::MAXIMUM_TITLE_LENGTH) {
			throw new InvalidExpenseException($this->l10n->t('The title must be between 1 and 255 characters long.'));
		}
		if ($input->amountCents <= 0) {
			throw new InvalidExpenseException($this->l10n->t('The amount must be greater than zero.'));
		}
		if ($input->amountCents > self::MAXIMUM_AMOUNT_CENTS) {
			throw new InvalidExpenseException($this->l10n->t('The amount must not exceed 1,000,000 €.'));
		}
	}

	private function validateReferences(int $projectId, ExpenseInput $input): void {
		if ($this->memberMapper->findInProject($input->payerMemberId, $projectId) === null) {
			throw new InvalidExpenseException($this->l10n->t('The member does not belong to this household account book.'));
		}
		if ($input->categoryId !== null && $this->categoryMapper->findInProject($input->categoryId, $projectId) === null) {
			throw new InvalidExpenseException($this->l10n->t('The category does not exist.'));
		}
	}
}
