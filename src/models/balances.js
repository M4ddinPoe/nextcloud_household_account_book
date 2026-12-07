import { shareCentsOf } from './expenseShares.js'

/**
 * What every member paid, what their part of the expenses is, and the difference.
 * A positive balance means the member gets money back, a negative one that they owe money.
 *
 * @param {Array<object>} expenses expenses from the API
 * @param {Array<{id: number, displayName: string}>} members all members of the household account book
 * @return {Array<{memberId: number, name: string, paidCents: number, shareCents: number, balanceCents: number}>} one row per member
 */
export function memberBalances(expenses, members) {
	const paid = new Map()
	const owed = new Map()
	for (const expense of expenses) {
		paid.set(expense.payerMemberId, (paid.get(expense.payerMemberId) ?? 0) + expense.amountCents)
		for (const { memberId, cents } of shareCentsOf(expense)) {
			owed.set(memberId, (owed.get(memberId) ?? 0) + cents)
		}
	}
	return members.map((member) => {
		const paidCents = paid.get(member.id) ?? 0
		const shareCents = owed.get(member.id) ?? 0
		return { memberId: member.id, name: member.displayName, paidCents, shareCents, balanceCents: paidCents - shareCents }
	})
}

/**
 * Few payments that settle all balances: the biggest debtor pays the biggest creditor, repeatedly.
 *
 * @param {Array<{memberId: number, balanceCents: number}>} balances result of memberBalances
 * @return {Array<{fromMemberId: number, toMemberId: number, cents: number}>} who pays whom how much
 */
export function settlements(balances) {
	const debtors = openAmounts(balances, -1)
	const creditors = openAmounts(balances, 1)
	const payments = []
	while (debtors.length > 0 && creditors.length > 0) {
		const [debtor, creditor] = [debtors[0], creditors[0]]
		const cents = Math.min(debtor.cents, creditor.cents)
		payments.push({ fromMemberId: debtor.memberId, toMemberId: creditor.memberId, cents })
		debtor.cents -= cents
		creditor.cents -= cents
		removeIfSettled(debtors)
		removeIfSettled(creditors)
	}
	return payments
}

/**
 * @param {Array<{memberId: number, balanceCents: number}>} balances balances of all members
 * @param {number} sign -1 for debtors, 1 for creditors
 * @return {Array<{memberId: number, cents: number}>} open amounts as positive cents, largest first
 */
function openAmounts(balances, sign) {
	return balances
		.filter((balance) => Math.sign(balance.balanceCents) === sign)
		.map((balance) => ({ memberId: balance.memberId, cents: Math.abs(balance.balanceCents) }))
		.sort((first, second) => second.cents - first.cents)
}

/**
 * @param {Array<{cents: number}>} amounts open amounts, largest first
 */
function removeIfSettled(amounts) {
	if (amounts[0].cents === 0) {
		amounts.shift()
	}
}
