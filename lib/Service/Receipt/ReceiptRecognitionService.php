<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Receipt;

use OCA\HouseholdAccountBook\AppInfo\Application;
use OCA\HouseholdAccountBook\Exception\InvalidReceiptException;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCP\IL10N;
use OCP\TaskProcessing\Exception\Exception as TaskProcessingException;
use OCP\TaskProcessing\IManager;
use OCP\TaskProcessing\Task;

/**
 * Reads date, amount and shop of a receipt with the AI of Nextcloud, if an administrator has set one up.
 */
class ReceiptRecognitionService {
	public function __construct(
		private IManager $taskProcessingManager,
		private TemporaryReceiptFiles $temporaryFiles,
		private ReceiptImage $receiptImage,
		private ReceiptAnswerParser $answerParser,
		private IL10N $l10n,
	) {
	}

	public function isAvailable(string $userId): bool {
		return $this->availableKind($userId) !== null;
	}

	/**
	 * @return int id of the started recognition
	 */
	public function start(string $userId, string $imageContent): int {
		$kind = $this->availableKind($userId) ?? throw new InvalidReceiptException($this->l10n->t('No AI for reading receipts is set up in Nextcloud.'));
		$extension = $this->receiptImage->extensionOf($imageContent);
		$this->temporaryFiles->deleteStale($userId);
		$fileId = $this->temporaryFiles->save($userId, $imageContent, $extension);
		$task = new Task($kind->value, $kind->input($fileId), Application::APP_ID, $userId);
		try {
			$this->taskProcessingManager->scheduleTask($task);
		} catch (TaskProcessingException) {
			$this->temporaryFiles->delete($userId, [$fileId]);
			throw new InvalidReceiptException($this->l10n->t('The receipt could not be sent to the AI of Nextcloud.'));
		}
		return (int)$task->getId();
	}

	/**
	 * Once the recognition is finished, its image and task are deleted; it can be read only once.
	 */
	public function result(string $userId, int $recognitionId): ReceiptRecognition {
		$task = $this->findTask($userId, $recognitionId);
		$kind = ReceiptTaskKind::from($task->getTaskTypeId());
		$recognition = $this->recognitionOf($task, $kind);
		if ($recognition->isFinished()) {
			$this->remove($userId, $task, $kind);
		}
		return $recognition;
	}

	/**
	 * For a recognition the browser no longer waits for: its image and task are deleted, even if it is still pending.
	 */
	public function cancel(string $userId, int $recognitionId): void {
		$task = $this->findTask($userId, $recognitionId);
		$this->remove($userId, $task, ReceiptTaskKind::from($task->getTaskTypeId()));
	}

	private function remove(string $userId, Task $task, ReceiptTaskKind $kind): void {
		$this->temporaryFiles->delete($userId, $kind->imageFileIds($task->getInput()));
		$this->taskProcessingManager->deleteTask($task);
	}

	private function availableKind(string $userId): ?ReceiptTaskKind {
		$available = $this->taskProcessingManager->getAvailableTaskTypeIds(false, $userId);
		foreach (ReceiptTaskKind::cases() as $kind) {
			if (in_array($kind->value, $available, true)) {
				return $kind;
			}
		}
		return null;
	}

	private function findTask(string $userId, int $recognitionId): Task {
		try {
			$task = $this->taskProcessingManager->getUserTask($recognitionId, $userId);
		} catch (TaskProcessingException) {
			throw new NotFoundException($this->l10n->t('The receipt recognition does not exist.'));
		}
		if ($task->getAppId() !== Application::APP_ID || ReceiptTaskKind::tryFrom($task->getTaskTypeId()) === null) {
			throw new NotFoundException($this->l10n->t('The receipt recognition does not exist.'));
		}
		return $task;
	}

	private function recognitionOf(Task $task, ReceiptTaskKind $kind): ReceiptRecognition {
		return match ($task->getStatus()) {
			Task::STATUS_SUCCESSFUL => $this->finishedRecognition($task->getOutput() ?? [], $kind),
			Task::STATUS_FAILED, Task::STATUS_CANCELLED => ReceiptRecognition::failed(),
			default => ReceiptRecognition::pending(),
		};
	}

	/**
	 * @param array<array-key, mixed> $output task output
	 */
	private function finishedRecognition(array $output, ReceiptTaskKind $kind): ReceiptRecognition {
		$answer = $output['output'] ?? null;
		$provider = $this->providerName($kind);
		if ($kind === ReceiptTaskKind::ImageAnalysis) {
			return is_string($answer) ? $this->analysisRecognition($answer, $provider) : ReceiptRecognition::failed();
		}
		return is_array($answer)
			? ReceiptRecognition::withText(implode("\n", array_filter($answer, is_string(...))), $provider)
			: ReceiptRecognition::failed();
	}

	/**
	 * Answers without usable JSON are passed on as text, so the browser can still read date and total from them.
	 */
	private function analysisRecognition(string $answer, ?string $provider): ReceiptRecognition {
		$fields = $this->answerParser->parse($answer);
		return $fields === null ? ReceiptRecognition::withText($answer, $provider) : ReceiptRecognition::withFields($fields, $provider);
	}

	/**
	 * The provider Nextcloud prefers for the task type; Nextcloud does not tell which one ran the task.
	 */
	private function providerName(ReceiptTaskKind $kind): ?string {
		try {
			return $this->taskProcessingManager->getPreferredProvider($kind->value)->getName();
		} catch (TaskProcessingException) {
			return null;
		}
	}
}
