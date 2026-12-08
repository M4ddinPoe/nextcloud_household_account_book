<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use OCA\HouseholdAccountBook\Db\Category;
use OCA\HouseholdAccountBook\Db\CategoryMapper;
use OCA\HouseholdAccountBook\Db\Project;
use OCA\HouseholdAccountBook\Service\DefaultCategories;
use OCP\IL10N;
use OCP\IUser;
use OCP\IUserManager;
use OCP\L10N\IFactory;
use PHPUnit\Framework\TestCase;

class DefaultCategoriesTest extends TestCase {
	/** @var list<array{int, ?int, string, int}> */
	private array $created = [];
	/** @var array<string, int> */
	private array $sortOrders = [];

	public function testCreatesTheGermanTreeForGermanCreators(): void {
		$this->createDefaultsInLanguage('de');

		$this->assertSame([
			[1, null, 'Leben', 5],
			[2, 1, 'Wohnung', 5],
			[3, 1, 'Versicherungen', 5],
			[4, null, 'Transport', 5],
			[5, 4, 'Auto', 5],
			[6, 5, 'Tanken', 5],
			[7, 5, 'Werkstatt', 5],
			[8, 5, 'Versicherung', 5],
			[9, 4, 'Bus & Bahn', 5],
			[10, null, 'Allgemein', 5],
			[11, null, 'Lernen / Weiterbildung', 5],
			[12, null, 'Party', 5],
			[13, 12, 'Geschenke', 5],
			[14, null, 'Restaurant', 5],
			[15, 14, 'Lieferdienst', 5],
			[16, null, 'Sport', 5],
			[17, 16, 'Ausrüstung', 5],
			[18, 16, 'Abos / Eintritte', 5],
			[19, null, 'Unterhaltung', 5],
			[20, 19, 'Streaming', 5],
			[21, 19, 'Musik', 5],
			[22, 19, 'Zeitungen/Magazine', 5],
			[23, null, 'Sonstiges', 5],
		], $this->created);
	}

	public function testCreatesEnglishNamesForEnglishCreators(): void {
		$this->createDefaultsInLanguage('en');

		$this->assertSame(['Life', 'Housing', 'Insurances', 'Transport', 'Car'], array_slice(array_column($this->created, 2), 0, 5));
		$this->assertSame('Miscellaneous', end($this->created)[2]);
	}

	public function testKeepsTheListedOrderOnEveryLevel(): void {
		$this->createDefaultsInLanguage('en');

		$this->assertSame(0, $this->sortOrders['Life']);
		$this->assertSame(1, $this->sortOrders['Transport']);
		$this->assertSame(8, $this->sortOrders['Miscellaneous']);
		$this->assertSame(0, $this->sortOrders['Housing']);
		$this->assertSame(1, $this->sortOrders['Insurances']);
	}

	public function testUsesTheServerLanguageWhenTheCreatorNoLongerExists(): void {
		$userManager = $this->createMock(IUserManager::class);
		$userManager->method('get')->with('alice')->willReturn(null);
		$l10nFactory = $this->createMock(IFactory::class);
		$l10nFactory->expects($this->once())->method('getUserLanguage')->with(null)->willReturn('de');
		$l10nFactory->method('get')->with('household_account_book', 'de')->willReturn($this->createL10nFor('de'));

		(new DefaultCategories($this->createRecordingMapper(), $l10nFactory, $userManager))->createFor($this->createProject());

		$this->assertSame('Leben', $this->created[0][2]);
	}

	private function createDefaultsInLanguage(string $language): void {
		$creator = $this->createMock(IUser::class);
		$userManager = $this->createMock(IUserManager::class);
		$userManager->method('get')->with('alice')->willReturn($creator);
		$l10nFactory = $this->createMock(IFactory::class);
		$l10nFactory->method('getUserLanguage')->with($creator)->willReturn($language);
		$l10nFactory->method('get')->with('household_account_book', $language)->willReturn($this->createL10nFor($language));

		(new DefaultCategories($this->createRecordingMapper(), $l10nFactory, $userManager))->createFor($this->createProject());
	}

	private function createL10nFor(string $language): IL10N {
		/** @var array{translations: array<string, string>} $germanFile */
		$germanFile = json_decode((string)file_get_contents(__DIR__ . '/../../../l10n/de.json'), true);
		$translations = $language === 'de' ? $germanFile['translations'] : [];
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(fn (string $text) => $translations[$text] ?? $text);
		return $l10n;
	}

	private function createRecordingMapper(): CategoryMapper {
		$categoryMapper = $this->createMock(CategoryMapper::class);
		$categoryMapper->method('insert')->willReturnCallback(function (Category $category) {
			$category->setId(count($this->created) + 1);
			$this->created[] = [$category->getId(), $category->getParentId(), $category->getName(), $category->getProjectId()];
			$this->sortOrders[$category->getName()] = $category->getSortOrder();
			return $category;
		});
		return $categoryMapper;
	}

	private function createProject(): Project {
		$project = new Project();
		$project->setId(5);
		$project->setCreatedBy('alice');
		return $project;
	}
}
