<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use OCA\HouseholdAccountBook\Exception\InvalidProjectException;
use OCA\HouseholdAccountBook\Service\MemberInput;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MemberInputTest extends TestCase {
	public function testFromRequestDataCreatesUserMember(): void {
		$memberInput = MemberInput::fromRequestData(['type' => 'user', 'userId' => 'alice']);

		$this->assertSame('alice', $memberInput->userId);
		$this->assertFalse($memberInput->isCustomMember());
	}

	public function testFromRequestDataCreatesCustomMember(): void {
		$memberInput = MemberInput::fromRequestData(['type' => 'custom', 'displayName' => 'Grandma']);

		$this->assertSame('Grandma', $memberInput->customName);
		$this->assertTrue($memberInput->isCustomMember());
	}

	/**
	 * @return array<string, array{mixed}>
	 */
	public static function provideInvalidRequestData(): array {
		return [
			'not an array' => ['alice'],
			'unknown type' => [['type' => 'group', 'userId' => 'admins']],
			'user without id' => [['type' => 'user']],
			'custom without name' => [['type' => 'custom', 'displayName' => 42]],
		];
	}

	#[DataProvider('provideInvalidRequestData')]
	public function testFromRequestDataRejectsInvalidData(mixed $requestData): void {
		$this->expectException(InvalidProjectException::class);

		MemberInput::fromRequestData($requestData);
	}
}
