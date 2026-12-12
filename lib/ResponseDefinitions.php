<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook;

/**
 * Shapes of the data the API returns. openapi-extractor turns them into the schemas of openapi.json.
 *
 * @psalm-type HouseholdAccountBookMember = array{
 *     id: int,
 *     userId: ?string,
 *     displayName: string,
 *     role: string,
 * }
 *
 * @psalm-type HouseholdAccountBookProject = array{
 *     id: int,
 *     title: string,
 *     members: list<HouseholdAccountBookMember>,
 * }
 *
 * @psalm-type HouseholdAccountBookCategory = array{
 *     id: int,
 *     parentId: ?int,
 *     name: string,
 *     sortOrder: int,
 * }
 *
 * @psalm-type HouseholdAccountBookExpenseShare = array{
 *     memberId: int,
 *     basisPoints: ?int,
 * }
 *
 * @psalm-type HouseholdAccountBookFixedEntry = array{
 *     id: int,
 *     payerMemberId: ?int,
 *     type: string,
 *     title: string,
 *     amountCents: int,
 *     categoryId: ?int,
 *     splitMode: ?string,
 *     shares: list<HouseholdAccountBookExpenseShare>,
 * }
 *
 * @psalm-type HouseholdAccountBookExpense = array{
 *     id: int,
 *     title: string,
 *     amountCents: int,
 *     categoryId: ?int,
 *     date: string,
 *     payerMemberId: int,
 *     splitMode: string,
 *     shares: list<HouseholdAccountBookExpenseShare>,
 * }
 */
final class ResponseDefinitions {
}
