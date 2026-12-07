import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'

/**
 * @typedef {object} ExpenseValues
 * @property {string} title title of the expense
 * @property {number} amountCents amount in cents
 * @property {number|null} categoryId optional category
 * @property {string} date day of the expense as "YYYY-MM-DD"
 * @property {number} payerMemberId member who paid
 * @property {string} splitMode "equal" or "percentage"
 * @property {Array<{memberId: number, basisPoints: number|null}>} shares members who share the expense
 */

/**
 * @param {number} projectId household account book
 * @param {number|null} expenseId expense, null for the collection
 */
function expensesUrl(projectId, expenseId = null) {
	const collectionUrl = generateUrl('/apps/household_account_book/api/projects/{projectId}/expenses', { projectId })
	return expenseId === null ? collectionUrl : `${collectionUrl}/${expenseId}`
}

/**
 * @param {number} projectId household account book
 * @return {Promise<Array<object>>} all expenses of the household account book, newest first
 */
export async function fetchExpenses(projectId) {
	const response = await axios.get(expensesUrl(projectId))
	return response.data
}

/**
 * @param {number} projectId household account book
 * @param {ExpenseValues} expense new expense
 */
export async function createExpense(projectId, expense) {
	const response = await axios.post(expensesUrl(projectId), expense)
	return response.data
}

/**
 * @param {number} projectId household account book
 * @param {number} expenseId expense to change
 * @param {ExpenseValues} expense changed values
 */
export async function updateExpense(projectId, expenseId, expense) {
	const response = await axios.put(expensesUrl(projectId, expenseId), expense)
	return response.data
}

/**
 * @param {number} projectId household account book
 * @param {number} expenseId expense to delete
 */
export async function deleteExpense(projectId, expenseId) {
	await axios.delete(expensesUrl(projectId, expenseId))
}
