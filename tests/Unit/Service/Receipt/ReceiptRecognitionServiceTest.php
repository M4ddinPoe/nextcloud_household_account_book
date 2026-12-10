<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service\Receipt;

use OCA\HouseholdAccountBook\Exception\InvalidReceiptException;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCA\HouseholdAccountBook\Service\Receipt\ReceiptAnswerParser;
use OCA\HouseholdAccountBook\Service\Receipt\ReceiptImage;
use OCA\HouseholdAccountBook\Service\Receipt\ReceiptRecognitionService;
use OCA\HouseholdAccountBook\Service\Receipt\ReceiptTaskKind;
use OCA\HouseholdAccountBook\Service\Receipt\TemporaryReceiptFiles;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCP\TaskProcessing\Exception\PreConditionNotMetException;
use OCP\TaskProcessing\IManager;
use OCP\TaskProcessing\IProvider;
use OCP\TaskProcessing\Task;
use OCP\TaskProcessing\TaskTypes\AnalyzeImages;
use OCP\TaskProcessing\TaskTypes\ImageToTextOpticalCharacterRecognition;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ReceiptRecognitionServiceTest extends TestCase {
	use CreatesTranslatingL10n;

	private IManager&MockObject $manager;
	private TemporaryReceiptFiles&MockObject $temporaryFiles;
	private ReceiptRecognitionService $service;

	protected function setUp(): void {
		$this->manager = $this->createMock(IManager::class);
		$this->temporaryFiles = $this->createMock(TemporaryReceiptFiles::class);
		$receiptImage = $this->createMock(ReceiptImage::class);
		$receiptImage->method('extensionOf')->willReturn('jpg');
		$this->service = new ReceiptRecognitionService($this->manager, $this->temporaryFiles, $receiptImage, new ReceiptAnswerParser(), $this->createTranslatingL10n());
	}

	public function testIsAvailableOnlyWithATaskTypeThatReadsImages(): void {
		$this->manager->method('getAvailableTaskTypeIds')->with(false, 'alice')->willReturnOnConsecutiveCalls(['core:text2text'], [ImageToTextOpticalCharacterRecognition::ID]);

		$this->assertFalse($this->service->isAvailable('alice'));
		$this->assertTrue($this->service->isAvailable('alice'));
	}

	public function testStartsAnImageAnalysisOfTheSavedReceiptWhenBothTaskTypesExist(): void {
		$this->manager->method('getAvailableTaskTypeIds')->willReturn([ImageToTextOpticalCharacterRecognition::ID, AnalyzeImages::ID]);
		$this->temporaryFiles->expects($this->once())->method('deleteStale')->with('alice');
		$this->temporaryFiles->method('save')->with('alice', 'jpeg-bytes', 'jpg')->willReturn(42);
		$this->manager->expects($this->once())->method('scheduleTask')->willReturnCallback(function (Task $task): void {
			$this->assertSame(AnalyzeImages::ID, $task->getTaskTypeId());
			$this->assertSame([42], $task->getInput()['images']);
			$this->assertSame('household_account_book', $task->getAppId());
			$task->setId(7);
		});

		$this->assertSame(7, $this->service->start('alice', 'jpeg-bytes'));
	}

	public function testDeletesTheSavedReceiptWhenTheTaskCannotBeScheduled(): void {
		$this->manager->method('getAvailableTaskTypeIds')->willReturn([AnalyzeImages::ID]);
		$this->temporaryFiles->method('save')->willReturn(42);
		$this->manager->method('scheduleTask')->willThrowException(new PreConditionNotMetException());
		$this->temporaryFiles->expects($this->once())->method('delete')->with('alice', [42]);
		$this->expectException(InvalidReceiptException::class);

		$this->service->start('alice', 'jpeg-bytes');
	}

	public function testRefusesToStartWithoutAi(): void {
		$this->manager->method('getAvailableTaskTypeIds')->willReturn([]);
		$this->temporaryFiles->expects($this->never())->method('save');
		$this->expectException(InvalidReceiptException::class);

		$this->service->start('alice', 'jpeg-bytes');
	}

	public function testKeepsThePendingRecognitionAndItsImage(): void {
		$this->manager->method('getUserTask')->willReturn($this->task(AnalyzeImages::ID, Task::STATUS_RUNNING));
		$this->temporaryFiles->expects($this->never())->method('delete');

		$this->assertSame(['status' => 'pending'], $this->service->result('alice', 7)->jsonSerialize());
	}

	public function testReturnsTheReadValuesAndCleansUpWhenTheAnalysisIsDone(): void {
		$this->usePreferredProvider('MistralAI');
		$task = $this->task(AnalyzeImages::ID, Task::STATUS_SUCCESSFUL, ['output' => '{"date": "2026-12-05", "total": "9.99", "merchant": "Bakery"}']);
		$this->manager->method('getUserTask')->with(7, 'alice')->willReturn($task);
		$this->temporaryFiles->expects($this->once())->method('delete')->with('alice', [42]);
		$this->manager->expects($this->once())->method('deleteTask')->with($task);

		$result = json_decode((string)json_encode($this->service->result('alice', 7)), true);

		$this->assertSame(['status' => 'done', 'fields' => ['date' => '2026-12-05', 'amountCents' => 999, 'merchant' => 'Bakery'], 'provider' => 'MistralAI'], $result);
	}

	public function testLeavesOutTheProviderWhenNextcloudCannotNameIt(): void {
		$this->manager->method('getPreferredProvider')->willThrowException(new \OCP\TaskProcessing\Exception\Exception());
		$this->manager->method('getUserTask')->willReturn($this->task(AnalyzeImages::ID, Task::STATUS_SUCCESSFUL, ['output' => '{"total": "1.00"}']));

		$this->assertArrayNotHasKey('provider', $this->service->result('alice', 7)->jsonSerialize());
	}

	public function testReturnsAnAnalysisAnswerWithoutUsableJsonAsText(): void {
		$this->usePreferredProvider('MistralAI');
		$answer = "KIOSK AM PARK\nZu zahlen 4,10 EUR\n28.11.2026";
		$this->manager->method('getUserTask')->willReturn($this->task(AnalyzeImages::ID, Task::STATUS_SUCCESSFUL, ['output' => $answer]));

		$this->assertSame(['status' => 'done', 'text' => $answer, 'provider' => 'MistralAI'], $this->service->result('alice', 7)->jsonSerialize());
	}

	public function testReturnsTheTextOfATextRecognition(): void {
		$this->usePreferredProvider('LocalAI');
		$this->manager->method('getUserTask')->willReturn($this->task(ImageToTextOpticalCharacterRecognition::ID, Task::STATUS_SUCCESSFUL, ['output' => ['BAKERY', 'SUM 9,99']]));

		$this->assertSame(['status' => 'done', 'text' => "BAKERY\nSUM 9,99", 'provider' => 'LocalAI'], $this->service->result('alice', 7)->jsonSerialize());
	}

	public function testReportsFailedTasks(): void {
		$this->manager->method('getUserTask')->willReturn($this->task(AnalyzeImages::ID, Task::STATUS_FAILED));
		$this->temporaryFiles->expects($this->once())->method('delete');

		$this->assertSame(['status' => 'failed'], $this->service->result('alice', 7)->jsonSerialize());
	}

	public function testDoesNotShowTasksOfOtherApps(): void {
		$this->manager->method('getUserTask')->willReturn(new Task(AnalyzeImages::ID, ['images' => [42], 'input' => ''], 'assistant', 'alice'));
		$this->expectException(NotFoundException::class);

		$this->service->result('alice', 7);
	}

	public function testCancellingDeletesTheTaskAndItsImageEvenIfItIsStillPending(): void {
		$task = $this->task(AnalyzeImages::ID, Task::STATUS_SCHEDULED);
		$this->manager->method('getUserTask')->with(7, 'alice')->willReturn($task);
		$this->temporaryFiles->expects($this->once())->method('delete')->with('alice', [42]);
		$this->manager->expects($this->once())->method('deleteTask')->with($task);

		$this->service->cancel('alice', 7);
	}

	public function testCannotCancelTasksOfOtherApps(): void {
		$this->manager->method('getUserTask')->willReturn(new Task(AnalyzeImages::ID, ['images' => [42], 'input' => ''], 'assistant', 'alice'));
		$this->manager->expects($this->never())->method('deleteTask');
		$this->expectException(NotFoundException::class);

		$this->service->cancel('alice', 7);
	}

	private function usePreferredProvider(string $name): void {
		$provider = $this->createMock(IProvider::class);
		$provider->method('getName')->willReturn($name);
		$this->manager->method('getPreferredProvider')->willReturn($provider);
	}

	/**
	 * @param array<string, mixed>|null $output
	 */
	private function task(string $taskTypeId, int $status, ?array $output = null): Task {
		$kind = ReceiptTaskKind::from($taskTypeId);
		$task = new Task($taskTypeId, $kind->input(42), 'household_account_book', 'alice');
		$task->setStatus($status);
		$task->setOutput($output);
		return $task;
	}
}
