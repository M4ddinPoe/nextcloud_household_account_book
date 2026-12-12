<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

use OCA\HouseholdAccountBook\Db\Category;
use OCA\HouseholdAccountBook\Db\CategoryMapper;
use OCA\HouseholdAccountBook\Db\Expense;
use OCA\HouseholdAccountBook\Db\ExpenseMapper;
use OCA\HouseholdAccountBook\Db\ExpenseShareMapper;
use OCA\HouseholdAccountBook\Db\FixedEntry;
use OCA\HouseholdAccountBook\Db\FixedEntryMapper;
use OCA\HouseholdAccountBook\Db\FixedEntryShareMapper;
use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Db\ProjectMapper;
use OCA\HouseholdAccountBook\Service\ProjectAccess;
use OCP\AppFramework\Utility\ITimeFactory;

/**
 * Collects members, categories, fixed entries and variable expenses of a household account book.
 * Entries refer to members and categories by their id within the file, so ExportFileParser can import it again.
 */
class ProjectExporter {
	public const FORMAT = 'household_account_book';
	public const VERSION = 2;

	public function __construct(
		private ProjectMapper $projectMapper,
		private MemberMapper $memberMapper,
		private CategoryMapper $categoryMapper,
		private FixedEntryMapper $fixedEntryMapper,
		private FixedEntryShareMapper $fixedEntryShareMapper,
		private ExpenseMapper $expenseMapper,
		private ExpenseShareMapper $shareMapper,
		private ProjectAccess $projectAccess,
		private ITimeFactory $timeFactory,
	) {
	}

	public function export(int $projectId, string $userId): ProjectExport {
		$this->projectAccess->requireAdmin($projectId, $userId);
		$project = $this->projectMapper->findById($projectId);
		$now = $this->timeFactory->now();
		return new ProjectExport($project->getTitle(), $now->format('Y-m-d'), [
			'format' => self::FORMAT,
			'version' => self::VERSION,
			'exportedAt' => $now->format(DATE_ATOM),
			'project' => ['title' => $project->getTitle()],
			'members' => array_map($this->exportMember(...), $this->memberMapper->findAllForProject($projectId)),
			'categories' => array_map($this->exportCategory(...), $this->categoryMapper->findAllForProject($projectId)),
			'fixedEntries' => $this->exportFixedEntries($projectId),
			'expenses' => $this->exportExpenses($projectId),
		]);
	}

	private function exportMember(Member $member): array {
		return ['id' => $member->getId(), 'userId' => $member->getUserId(), 'displayName' => $member->getDisplayName(), 'role' => $member->getRole()];
	}

	private function exportCategory(Category $category): array {
		return ['id' => $category->getId(), 'parentId' => $category->getParentId(), 'name' => $category->getName(), 'sortOrder' => $category->getSortOrder()];
	}

	private function exportFixedEntries(int $projectId): array {
		$sharesByEntry = [];
		foreach ($this->fixedEntryShareMapper->findAllForProject($projectId) as $share) {
			$sharesByEntry[$share->getFixedEntryId()][] = ['memberId' => $share->getMemberId(), 'basisPoints' => $share->getBasisPoints()];
		}
		return array_map(fn (FixedEntry $entry) => [
			'title' => $entry->getTitle(),
			'amountCents' => $entry->getAmountCents(),
			'type' => $entry->getType(),
			'payerMemberId' => $entry->getMemberId(),
			'categoryId' => $entry->getCategoryId(),
			'splitMode' => $entry->getSplitMode(),
			'shares' => $sharesByEntry[$entry->getId()] ?? [],
		], $this->fixedEntryMapper->findAllForProject($projectId));
	}

	private function exportExpenses(int $projectId): array {
		$sharesByExpense = [];
		foreach ($this->shareMapper->findAllForProject($projectId) as $share) {
			$sharesByExpense[$share->getExpenseId()][] = ['memberId' => $share->getMemberId(), 'basisPoints' => $share->getBasisPoints()];
		}
		return array_map(fn (Expense $expense) => [
			'title' => $expense->getTitle(),
			'amountCents' => $expense->getAmountCents(),
			'date' => $expense->formattedDate(),
			'payerMemberId' => $expense->getPayerMemberId(),
			'categoryId' => $expense->getCategoryId(),
			'splitMode' => $expense->getSplitMode(),
			'shares' => $sharesByExpense[$expense->getId()] ?? [],
		], $this->expenseMapper->findAllForProject($projectId));
	}
}
