<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Support;

use OCP\IL10N;

/**
 * For test cases: an IL10N mock that returns the untranslated text with its parameters filled in.
 */
trait CreatesTranslatingL10n {
	private function createTranslatingL10n(): IL10N {
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(fn (string $text, array $parameters = []) => vsprintf($text, $parameters));
		return $l10n;
	}
}
