import { defineStore } from 'pinia'
import { ref } from 'vue'
import { createExpense, deleteExpense, fetchExpenses, updateExpense } from '../services/expenseApi.js'

/**
 * Newest expenses first, like the server returns them.
 *
 * @param {Array<{id: number, date: string}>} expenses expenses to sort
 */
function sortNewestFirst(expenses) {
	return [...expenses].sort((first, second) => second.date.localeCompare(first.date) || second.id - first.id)
}

export const useExpenseStore = defineStore('expenses', () => {
	const expensesByProject = ref({})

	/**
	 * @param {number} projectId household account book
	 */
	function expensesOf(projectId) {
		return expensesByProject.value[projectId] ?? []
	}

	/**
	 * @param {number} projectId household account book
	 */
	async function loadExpenses(projectId) {
		expensesByProject.value[projectId] = await fetchExpenses(projectId)
	}

	/**
	 * @param {number} projectId household account book
	 * @param {object} expense new expense
	 */
	async function addExpense(projectId, expense) {
		const createdExpense = await createExpense(projectId, expense)
		expensesByProject.value[projectId] = sortNewestFirst([...expensesOf(projectId), createdExpense])
	}

	/**
	 * @param {number} projectId household account book
	 * @param {number} expenseId expense to change
	 * @param {object} expense changed values
	 */
	async function changeExpense(projectId, expenseId, expense) {
		const changedExpense = await updateExpense(projectId, expenseId, expense)
		expensesByProject.value[projectId] = sortNewestFirst(expensesOf(projectId)
			.map((existing) => existing.id === expenseId ? changedExpense : existing))
	}

	/**
	 * @param {number} projectId household account book
	 * @param {number} expenseId expense to delete
	 */
	async function removeExpense(projectId, expenseId) {
		await deleteExpense(projectId, expenseId)
		expensesByProject.value[projectId] = expensesOf(projectId).filter((existing) => existing.id !== expenseId)
	}

	return { expensesOf, loadExpenses, addExpense, changeExpense, removeExpense }
})
