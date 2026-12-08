import { describe, expect, it } from 'vitest'
import { importSummaryLines } from './importSummary.js'

describe('importSummaryLines', () => {
	it('lists what the import added and skipped', () => {
		expect(importSummaryLines({ createdMembers: ['Carol'], createdCategories: ['Food', 'Travel'], fixedEntries: 1, expenses: 12, skipped: 2 })).toEqual([
			'1 fixed entry imported',
			'12 variable expenses imported',
			'New members: Carol',
			'New categories: Food, Travel',
			'2 deleted or empty bills skipped',
		])
	})

	it('leaves out members, categories and skipped bills when there are none', () => {
		expect(importSummaryLines({ createdMembers: [], createdCategories: [], fixedEntries: 0, expenses: 3, skipped: 0 })).toEqual([
			'0 fixed entries imported',
			'3 variable expenses imported',
		])
	})
})
