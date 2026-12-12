import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createFixedEntry, deleteFixedEntry, fetchFixedEntries, updateFixedEntry } from '../services/fixedEntryApi.js'
import { useFixedEntryStore } from './fixedEntries.js'

vi.mock('../services/fixedEntryApi.js')

const rent = { id: 1, title: 'Rent', amountCents: 95000, type: 'monthly_expense', payerMemberId: null, splitMode: 'equal', shares: [] }

describe('fixed entry store', () => {
	let store

	beforeEach(async () => {
		setActivePinia(createPinia())
		vi.resetAllMocks()
		fetchFixedEntries.mockResolvedValue([rent])
		store = useFixedEntryStore()
		await store.loadEntries(5)
	})

	it('keeps entries per household account book', () => {
		expect(store.entriesOf(5)).toEqual([rent])
		expect(store.entriesOf(6)).toEqual([])
	})

	it('adds created entries', async () => {
		createFixedEntry.mockResolvedValue({ ...rent, id: 2, title: 'Power' })

		await store.addEntry(5, { title: 'Power' })

		expect(store.entriesOf(5).map((entry) => entry.title)).toEqual(['Rent', 'Power'])
	})

	it('replaces changed entries', async () => {
		updateFixedEntry.mockResolvedValue({ ...rent, amountCents: 99000 })

		await store.changeEntry(5, 1, { amountCents: 99000 })

		expect(updateFixedEntry).toHaveBeenCalledWith(5, 1, { amountCents: 99000 })
		expect(store.entriesOf(5)[0].amountCents).toBe(99000)
	})

	it('removes deleted entries', async () => {
		deleteFixedEntry.mockResolvedValue()

		await store.removeEntry(5, 1)

		expect(store.entriesOf(5)).toEqual([])
	})
})
