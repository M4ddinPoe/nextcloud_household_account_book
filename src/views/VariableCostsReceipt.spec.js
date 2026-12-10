import { flushPromises } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import ExpenseForm from '../components/expenses/ExpenseForm.vue'
import ReceiptDialog from '../components/receipts/ReceiptDialog.vue'
import ReceiptSourceChooser from '../components/receipts/ReceiptSourceChooser.vue'
import { createExpense } from '../services/expenseApi.js'
import { fetchNextcloudFile } from '../services/nextcloudFileContent.js'
import { ImageConversionBlockedError, prepareReceiptImage } from '../services/receiptImage.js'
import { recognizeReceipt } from '../services/receiptRecognition.js'
import { equalShares, iconButton, mountVariableCosts } from '../test/variableCosts.js'

vi.mock('../services/projectApi.js')
vi.mock('../services/expenseApi.js')
vi.mock('../services/categoryApi.js')
vi.mock('../services/receiptImage.js')
vi.mock('../services/receiptRecognition.js')
vi.mock('../services/nextcloudFileContent.js')
vi.mock('@nextcloud/auth', () => ({ getCurrentUser: () => ({ uid: 'bob', displayName: 'Bob' }) }))

const photo = new File(['photo'], 'receipt.jpg', { type: 'image/jpeg' })
const preparedImage = new Blob(['jpeg'], { type: 'image/jpeg' })

describe('VariableCostsView capturing receipts', () => {
	let wrapper = null

	/**
	 * Opens the receipt dialog and returns it.
	 */
	async function openReceiptDialog() {
		await iconButton(wrapper, 'Capture receipt').trigger('click')
		return wrapper.findComponent(ReceiptDialog)
	}

	beforeEach(async () => {
		vi.resetAllMocks()
		vi.useFakeTimers({ toFake: ['Date'] })
		vi.setSystemTime(new Date(2026, 11, 7, 12))
		URL.createObjectURL = vi.fn(() => 'blob:receipt')
		URL.revokeObjectURL = vi.fn()
		prepareReceiptImage.mockResolvedValue(preparedImage)
		wrapper = await mountVariableCosts()
	})

	afterEach(() => {
		wrapper?.unmount()
		wrapper = null
		vi.useRealTimers()
		vi.restoreAllMocks()
	})

	it('suggests the read values next to the receipt and creates the checked expense', async () => {
		recognizeReceipt.mockResolvedValue({ fields: { date: '2026-12-05', amountCents: 1234, merchant: 'Bakery' }, reader: { kind: 'server', provider: 'MistralAI' } })
		createExpense.mockResolvedValue({ id: 3, title: 'Bakery', amountCents: 1234, categoryId: null, date: '2026-12-05', payerMemberId: 2, splitMode: 'equal', shares: equalShares })
		const dialog = await openReceiptDialog()

		dialog.findComponent(ReceiptSourceChooser).vm.$emit('uploaded', photo)
		await flushPromises()

		expect(recognizeReceipt).toHaveBeenCalledWith(preparedImage)
		expect(document.body.querySelector('.receipt-image-viewer__image').getAttribute('src')).toBe('blob:receipt')
		const form = dialog.findComponent(ExpenseForm)
		const [titleInput, amountInput] = form.findAll('input')
		expect(titleInput.element.value).toBe('Bakery')
		expect(amountInput.element.value).toBe('12,34')
		expect(document.body.textContent).toContain('Read by the AI of Nextcloud (MistralAI).')

		await form.find('form').trigger('submit')
		await flushPromises()

		expect(createExpense).toHaveBeenCalledWith(5, expect.objectContaining({ title: 'Bakery', amountCents: 1234, date: '2026-12-05', payerMemberId: 2, splitMode: 'equal' }))
		expect(wrapper.findComponent(ReceiptDialog).exists()).toBe(false)
	})

	it('asks to enter the values when nothing could be read', async () => {
		recognizeReceipt.mockResolvedValue({ fields: { date: null, amountCents: null, merchant: null }, reader: { kind: 'none', reason: 'failed' } })
		const dialog = await openReceiptDialog()

		dialog.findComponent(ReceiptSourceChooser).vm.$emit('uploaded', photo)
		await flushPromises()

		expect(document.body.textContent).toContain('Date and amount could not be read.')
		expect(document.body.textContent).toContain('Neither the AI of Nextcloud nor the text recognition in the browser could read the receipt.')
		expect(dialog.findComponent(ExpenseForm).findAll('input')[1].element.value).toBe('')
	})

	it('reads an image chosen in the Nextcloud files', async () => {
		fetchNextcloudFile.mockResolvedValue(photo)
		recognizeReceipt.mockResolvedValue({ fields: { date: null, amountCents: 500, merchant: null }, reader: { kind: 'browser', reason: 'unavailable' } })
		const dialog = await openReceiptDialog()

		dialog.findComponent(ReceiptSourceChooser).vm.$emit('picked', '/Receipts/bakery.jpg')
		await flushPromises()

		expect(fetchNextcloudFile).toHaveBeenCalledWith('/Receipts/bakery.jpg')
		expect(document.body.textContent).toContain('Read in the browser with tesseract.js, because no AI for reading receipts is set up in Nextcloud.')
		expect(prepareReceiptImage).toHaveBeenCalledWith(photo)
		expect(dialog.findComponent(ExpenseForm).exists()).toBe(true)
	})

	it('lets the user choose another image when the chosen one cannot be opened', async () => {
		prepareReceiptImage.mockRejectedValue(new Error('HEIC'))
		const dialog = await openReceiptDialog()

		dialog.findComponent(ReceiptSourceChooser).vm.$emit('uploaded', photo)
		await flushPromises()

		expect(document.body.textContent).toContain('The image could not be opened.')
		expect(dialog.findComponent(ReceiptSourceChooser).exists()).toBe(true)
		expect(recognizeReceipt).not.toHaveBeenCalled()
	})

	it('explains when the browser blocks converting a large image', async () => {
		prepareReceiptImage.mockRejectedValue(new ImageConversionBlockedError())
		const dialog = await openReceiptDialog()

		dialog.findComponent(ReceiptSourceChooser).vm.$emit('uploaded', photo)
		await flushPromises()

		expect(document.body.textContent).toContain('Your browser blocks converting this image')
		expect(recognizeReceipt).not.toHaveBeenCalled()
	})
})
