import { flushPromises } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import SetupView from './SetupView.vue'
import { downloadTextFile } from '../services/browserDownload.js'
import { fetchCategories } from '../services/categoryApi.js'
import { confirmAction } from '../services/confirmation.js'
import { fetchExpenses } from '../services/expenseApi.js'
import { fetchFixedEntries } from '../services/fixedEntryApi.js'
import { pickNextcloudFile, pickNextcloudFolder } from '../services/nextcloudFilePicker.js'
import { fetchProjects } from '../services/projectApi.js'
import { fetchExport, importNextcloudFile, importUploadedFile, saveExportToFiles } from '../services/transferApi.js'
import { mountWithApp } from '../test/mountWithApp.js'

vi.mock('../services/projectApi.js')
vi.mock('../services/projectSettingsApi.js')
vi.mock('../services/categoryApi.js')
vi.mock('../services/fixedEntryApi.js')
vi.mock('../services/expenseApi.js')
vi.mock('../services/transferApi.js')
vi.mock('../services/nextcloudFilePicker.js')
vi.mock('../services/browserDownload.js')
vi.mock('../services/confirmation.js')

const currentUser = vi.hoisted(() => ({ uid: 'alice', displayName: 'Alice' }))
vi.mock('@nextcloud/auth', () => ({ getCurrentUser: () => currentUser }))

const project = {
	id: 5,
	title: 'Family',
	members: [{ id: 1, userId: 'alice', displayName: 'Alice', role: 'admin' }, { id: 2, userId: 'bob', displayName: 'Bob', role: 'member' }],
}
const summary = { createdMembers: ['Carol'], createdCategories: [], fixedEntries: 0, expenses: 2, skipped: 1 }

/**
 * @param {object} wrapper mounted component
 * @param {string} label accessible label of the icon button
 */
function button(wrapper, label) {
	return wrapper.findAll('button').find((candidate) => candidate.attributes('aria-label') === label)
}

describe('SetupView import and export', () => {
	let wrapper = null

	beforeEach(async () => {
		vi.resetAllMocks()
		currentUser.uid = 'alice'
		fetchProjects.mockResolvedValue([project, { ...project, id: 6, title: 'Holiday' }])
		fetchCategories.mockResolvedValue([])
		fetchFixedEntries.mockResolvedValue([])
		fetchExpenses.mockResolvedValue([])
		confirmAction.mockResolvedValue(true)
		wrapper = (await mountWithApp(SetupView, { path: '/projects/5/setup', props: { projectId: 5 } })).wrapper
	})

	afterEach(() => {
		wrapper?.unmount()
		wrapper = null
		vi.restoreAllMocks()
	})

	it('downloads the export file', async () => {
		fetchExport.mockResolvedValue({ fileName: 'Family 2026-12-08.json', content: '{}' })

		await button(wrapper, 'Download export').trigger('click')
		await flushPromises()

		expect(downloadTextFile).toHaveBeenCalledWith('Family 2026-12-08.json', '{}', 'application/json')
	})

	it('saves the export in the chosen Nextcloud folder', async () => {
		pickNextcloudFolder.mockResolvedValue('/Backups')
		saveExportToFiles.mockResolvedValue('/Backups/Family 2026-12-08.json')

		await button(wrapper, 'Save export in Nextcloud').trigger('click')
		await flushPromises()

		expect(saveExportToFiles).toHaveBeenCalledWith(5, '/Backups')
		expect(wrapper.text()).toContain('The export was saved as /Backups/Family 2026-12-08.json.')
	})

	it('imports a Cospend file from Nextcloud and shows what was added', async () => {
		pickNextcloudFile.mockResolvedValue('/Cospend/family.csv')
		importNextcloudFile.mockResolvedValue(summary)
		await wrapper.findAll('input[type="radio"]').find((input) => input.element.value === 'cospend').setValue(true)

		await button(wrapper, 'Choose file in Nextcloud').trigger('click')
		await flushPromises()

		expect(importNextcloudFile).toHaveBeenCalledWith(5, 'cospend', '/Cospend/family.csv')
		expect(wrapper.text()).toContain('2 variable expenses imported')
		expect(wrapper.text()).toContain('New members: Carol')
		expect(fetchExpenses).toHaveBeenCalledTimes(1)
	})

	it('imports an uploaded export file and shows the error of a rejected import', async () => {
		importUploadedFile.mockRejectedValue({ response: { data: { message: 'The export file is damaged.' } } })
		const file = new File(['{}'], 'family.json', { type: 'application/json' })
		const input = wrapper.find('input[type="file"]')
		Object.defineProperty(input.element, 'files', { value: [file] })

		await input.trigger('change')
		await flushPromises()

		expect(importUploadedFile).toHaveBeenCalledWith(5, 'household_account_book', file)
		expect(wrapper.text()).toContain('The export file is damaged.')
	})

	it('imports nothing when the import is not confirmed', async () => {
		confirmAction.mockResolvedValue(false)
		pickNextcloudFile.mockResolvedValue('/family.json')

		await button(wrapper, 'Choose file in Nextcloud').trigger('click')
		await flushPromises()

		expect(importNextcloudFile).not.toHaveBeenCalled()
	})

	it('forgets the messages of the previous household account book', async () => {
		pickNextcloudFolder.mockResolvedValue('/Backups')
		saveExportToFiles.mockResolvedValue('/Backups/Family 2026-12-08.json')
		await button(wrapper, 'Save export in Nextcloud').trigger('click')
		await flushPromises()

		await wrapper.setProps({ projectId: 6 })

		expect(wrapper.text()).not.toContain('The export was saved')
	})

	it('is not offered to members', async () => {
		wrapper.unmount()
		currentUser.uid = 'bob'
		wrapper = (await mountWithApp(SetupView, { path: '/projects/5/setup', props: { projectId: 5 } })).wrapper

		expect(button(wrapper, 'Download export')).toBeUndefined()
		expect(wrapper.text()).not.toContain('Import')
	})
})
