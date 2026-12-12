import { flushPromises } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import ExpenseForm from '../components/expenses/ExpenseForm.vue'
import ShareEditor from '../components/expenses/ShareEditor.vue'
import ReceiptDialog from '../components/receipts/ReceiptDialog.vue'
import ReceiptSourceChooser from '../components/receipts/ReceiptSourceChooser.vue'
import { createExpense } from '../services/expenseApi.js'
import { fetchNextcloudFile } from '../services/nextcloudFileContent.js'
import { pickNextcloudFile } from '../services/nextcloudFilePicker.js'
import { prepareReceiptImage } from '../services/receiptImage.js'
import { recognizeReceipt } from '../services/receiptRecognition.js'
import { iconButton, mountVariableCosts } from '../test/variableCosts.js'

vi.mock('../services/projectApi.js')
vi.mock('../services/expenseApi.js')
vi.mock('../services/categoryApi.js')
vi.mock('../services/receiptImage.js')
vi.mock('../services/receiptRecognition.js')
vi.mock('../services/nextcloudFileContent.js')
vi.mock('../services/nextcloudFilePicker.js')
vi.mock('@nextcloud/auth', () => ({ getCurrentUser: () => ({ uid: 'bob', displayName: 'Bob' }) }))

const photo = new File(['photo'], 'receipt.jpg', { type: 'image/jpeg' })
const onlyBob = { isUnequal: false, participants: [{ memberId: 1, name: 'Alice', isSelected: false, percentText: '0' }, { memberId: 2, name: 'Bob', isSelected: true, percentText: '100' }] }

describe('VariableCostsView capturing several receipts in a row', () => {
	let wrapper = null
	let fileInputClick = null

	/**
	 * @return {object} the receipt dialog
	 */
	const dialog = () => wrapper.findComponent(ReceiptDialog)

	/**
	 * Shares the reviewed expense only with Bob and saves it with "Save and next".
	 */
	async function saveOnlyForBobAndNext() {
		const form = dialog().findComponent(ExpenseForm)
		form.findComponent(ShareEditor).vm.$emit('update:modelValue', onlyBob)
		await flushPromises()
		await form.findAll('button').find((button) => button.text() === 'Save and next').trigger('click')
		await flushPromises()
	}

	beforeEach(async () => {
		vi.resetAllMocks()
		vi.useFakeTimers({ toFake: ['Date'] })
		vi.setSystemTime(new Date(2026, 11, 7, 12))
		URL.createObjectURL = vi.fn(() => 'blob:receipt')
		URL.revokeObjectURL = vi.fn()
		fileInputClick = vi.spyOn(HTMLInputElement.prototype, 'click').mockImplementation(() => {})
		prepareReceiptImage.mockResolvedValue(new Blob(['jpeg'], { type: 'image/jpeg' }))
		recognizeReceipt.mockResolvedValue({ fields: { date: '2026-12-05', amountCents: 1234, merchant: 'Bakery' }, reader: { kind: 'server', provider: 'MistralAI' } })
		createExpense.mockResolvedValue({ id: 3, title: 'Bakery', amountCents: 1234, categoryId: null, date: '2026-12-05', payerMemberId: 2, splitMode: 'equal', shares: [{ memberId: 2, basisPoints: null }] })
		wrapper = await mountVariableCosts()
		await iconButton(wrapper, 'Capture receipt').trigger('click')
	})

	afterEach(() => {
		wrapper?.unmount()
		wrapper = null
		vi.useRealTimers()
		vi.restoreAllMocks()
	})

	it('saves the receipt, opens the photo upload again and keeps who shares the expense', async () => {
		dialog().findComponent(ReceiptSourceChooser).vm.$emit('uploaded', photo)
		await flushPromises()
		expect(fileInputClick).not.toHaveBeenCalled()

		await saveOnlyForBobAndNext()

		expect(createExpense).toHaveBeenCalledWith(5, expect.objectContaining({ title: 'Bakery', splitMode: 'equal', shares: [{ memberId: 2, basisPoints: null }] }))
		expect(dialog().findComponent(ReceiptSourceChooser).exists()).toBe(true)
		expect(fileInputClick).toHaveBeenCalledTimes(1)
		expect(pickNextcloudFile).not.toHaveBeenCalled()

		dialog().findComponent(ReceiptSourceChooser).vm.$emit('uploaded', photo)
		await flushPromises()

		const nextForm = dialog().findComponent(ExpenseForm)
		expect(nextForm.findAll('input')[0].element.value).toBe('Bakery')
		expect(nextForm.findComponent(ShareEditor).props('modelValue').participants.map((participant) => participant.isSelected)).toEqual([false, true])
	})

	it('saves the receipt and opens the Nextcloud file picker again', async () => {
		fetchNextcloudFile.mockResolvedValue(photo)
		pickNextcloudFile.mockResolvedValue('/Receipts/second.jpg')
		dialog().findComponent(ReceiptSourceChooser).vm.$emit('picked', '/Receipts/first.jpg')
		await flushPromises()

		await saveOnlyForBobAndNext()

		expect(pickNextcloudFile).toHaveBeenCalledTimes(1)
		expect(fetchNextcloudFile).toHaveBeenLastCalledWith('/Receipts/second.jpg')
		expect(fileInputClick).not.toHaveBeenCalled()
		expect(dialog().findComponent(ExpenseForm).exists()).toBe(true)
	})

	it('shows the error instead of opening the source again when the next image cannot be opened', async () => {
		fetchNextcloudFile.mockResolvedValue(photo)
		pickNextcloudFile.mockResolvedValue('/Receipts/second.jpg')
		dialog().findComponent(ReceiptSourceChooser).vm.$emit('picked', '/Receipts/first.jpg')
		await flushPromises()
		prepareReceiptImage.mockRejectedValue(new Error('HEIC'))

		await saveOnlyForBobAndNext()

		expect(document.body.textContent).toContain('The image could not be opened.')
		expect(dialog().findComponent(ReceiptSourceChooser).exists()).toBe(true)
		expect(pickNextcloudFile).toHaveBeenCalledTimes(1)
	})

	it('closes the dialog after saving with save', async () => {
		dialog().findComponent(ReceiptSourceChooser).vm.$emit('uploaded', photo)
		await flushPromises()

		await dialog().findComponent(ExpenseForm).find('form').trigger('submit')
		await flushPromises()

		expect(dialog().exists()).toBe(false)
		expect(fileInputClick).not.toHaveBeenCalled()
	})
})
