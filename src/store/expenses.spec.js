import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createExpense, deleteExpense, fetchExpenses, updateExpense } from '../services/expenseApi.js'
import { useExpenseStore } from './expenses.js'

vi.mock('../services/expenseApi.js')

const pizza = { id: 1, title: 'Pizza', amountCents: 3000, date: '2026-12-05' }

describe('expense store', () => {
	let store

	beforeEach(async () => {
		setActivePinia(createPinia())
		vi.resetAllMocks()
		fetchExpenses.mockResolvedValue([pizza])
		store = useExpenseStore()
		await store.loadExpenses(5)
	})

	it('keeps expenses per household account book', () => {
		expect(store.expensesOf(5)).toEqual([pizza])
		expect(store.expensesOf(6)).toEqual([])
	})

	it('sorts added expenses by date, newest first', async () => {
		createExpense.mockResolvedValueOnce({ ...pizza, id: 2, title: 'Cinema', date: '2026-12-07' })
		createExpense.mockResolvedValueOnce({ ...pizza, id: 3, title: 'Bakery', date: '2026-12-01' })

		await store.addExpense(5, {})
		await store.addExpense(5, {})

		expect(store.expensesOf(5).map((expense) => expense.title)).toEqual(['Cinema', 'Pizza', 'Bakery'])
	})

	it('replaces changed expenses', async () => {
		updateExpense.mockResolvedValue({ ...pizza, amountCents: 3500 })

		await store.changeExpense(5, 1, { amountCents: 3500 })

		expect(updateExpense).toHaveBeenCalledWith(5, 1, { amountCents: 3500 })
		expect(store.expensesOf(5)[0].amountCents).toBe(3500)
	})

	it('removes deleted expenses', async () => {
		deleteExpense.mockResolvedValue()

		await store.removeExpense(5, 1)

		expect(store.expensesOf(5)).toEqual([])
	})
})
