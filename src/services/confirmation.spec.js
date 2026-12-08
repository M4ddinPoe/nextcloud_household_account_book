import { showConfirmation } from '@nextcloud/dialogs'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { confirmAction } from './confirmation.js'

vi.mock('@nextcloud/dialogs', () => ({ showConfirmation: vi.fn() }))

const question = { title: 'Delete expense', text: 'Delete the expense Cinema?', confirmLabel: 'Delete', severity: 'error' }

describe('confirmAction', () => {
	beforeEach(() => {
		vi.resetAllMocks()
	})

	it('asks in a Nextcloud dialog with a cancel button', async () => {
		showConfirmation.mockResolvedValue(true)

		expect(await confirmAction(question)).toBe(true)
		expect(showConfirmation).toHaveBeenCalledWith({ name: 'Delete expense', text: 'Delete the expense Cinema?', labelConfirm: 'Delete', labelReject: 'Cancel', severity: 'error' })
	})

	it('counts a cancelled question as no', async () => {
		showConfirmation.mockResolvedValue(false)

		expect(await confirmAction(question)).toBe(false)
	})

	it('counts closing the dialog without an answer as no', async () => {
		showConfirmation.mockRejectedValue(new Error('Dialog closed'))

		expect(await confirmAction(question)).toBe(false)
	})
})
