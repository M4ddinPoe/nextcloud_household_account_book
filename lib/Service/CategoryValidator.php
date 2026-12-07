<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Exception\InvalidCategoryException;
use OCP\IL10N;

/**
 * Checks category names. Uniqueness per level is checked here and not by a unique index:
 * top-level categories have parent_id NULL, which a unique index would not compare, and only
 * the admin of a household account book changes categories, so parallel duplicates are unlikely.
 */
class CategoryValidator {
	private const MAXIMUM_NAME_LENGTH = 255;

	public function __construct(
		private IL10N $l10n,
	) {
	}

	/**
	 * @return string the trimmed name
	 */
	public function validate(CategoryTree $categoryTree, ?int $parentId, string $name, ?int $categoryId = null): string {
		$trimmedName = trim($name);
		if ($trimmedName === '' || mb_strlen($trimmedName) > self::MAXIMUM_NAME_LENGTH) {
			throw new InvalidCategoryException($this->l10n->t('Category names must be between 1 and 255 characters long.'));
		}
		if ($parentId !== null && !$categoryTree->contains($parentId)) {
			throw new InvalidCategoryException($this->l10n->t('The parent category does not exist.'));
		}
		if ($categoryTree->hasSiblingNamed($parentId, $trimmedName, $categoryId)) {
			throw new InvalidCategoryException($this->l10n->t('There is already a category named %s at this level.', [$trimmedName]));
		}
		return $trimmedName;
	}
}
