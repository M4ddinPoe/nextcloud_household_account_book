<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

class CodeSizeTest extends TestCase {
	private const MAXIMUM_LINES_PER_FILE = 200;
	private const CHECKED_DIRECTORIES = ['lib', 'src'];
	private const CHECKED_EXTENSIONS = ['php', 'js', 'vue'];

	#[DataProvider('provideSourceFiles')]
	public function testSourceFileDoesNotExceedMaximumLines(string $filePath): void {
		$lineCount = count(file($filePath));

		$this->assertLessThanOrEqual(
			self::MAXIMUM_LINES_PER_FILE,
			$lineCount,
			"$filePath has $lineCount lines. Split it up instead of raising the limit.",
		);
	}

	/**
	 * @return iterable<string, array{string}>
	 */
	public static function provideSourceFiles(): iterable {
		$projectRoot = dirname(__DIR__, 2);
		foreach (self::CHECKED_DIRECTORIES as $directory) {
			foreach (self::findSourceFiles("$projectRoot/$directory") as $filePath) {
				yield substr($filePath, strlen($projectRoot) + 1) => [$filePath];
			}
		}
	}

	/**
	 * @return iterable<string>
	 */
	private static function findSourceFiles(string $directory): iterable {
		$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS));
		/** @var SplFileInfo $file */
		foreach ($files as $file) {
			if (in_array($file->getExtension(), self::CHECKED_EXTENSIONS, true)) {
				yield $file->getPathname();
			}
		}
	}
}
