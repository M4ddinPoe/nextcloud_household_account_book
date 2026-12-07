import { defineStore } from 'pinia'
import { ref } from 'vue'
import { createFixedEntry, deleteFixedEntry, fetchFixedEntries, updateFixedEntry } from '../services/fixedEntryApi.js'

export const useFixedEntryStore = defineStore('fixedEntries', () => {
	const entriesByProject = ref({})

	/**
	 * @param {number} projectId household account book
	 */
	function entriesOf(projectId) {
		return entriesByProject.value[projectId] ?? []
	}

	/**
	 * @param {number} projectId household account book
	 */
	async function loadEntries(projectId) {
		entriesByProject.value[projectId] = await fetchFixedEntries(projectId)
	}

	/**
	 * @param {number} projectId household account book
	 * @param {object} entry new fixed entry
	 */
	async function addEntry(projectId, entry) {
		const createdEntry = await createFixedEntry(projectId, entry)
		entriesByProject.value[projectId] = [...entriesOf(projectId), createdEntry]
	}

	/**
	 * @param {number} projectId household account book
	 * @param {number} entryId fixed entry to change
	 * @param {object} entry changed values
	 */
	async function changeEntry(projectId, entryId, entry) {
		const changedEntry = await updateFixedEntry(projectId, entryId, entry)
		entriesByProject.value[projectId] = entriesOf(projectId).map((existing) => existing.id === entryId ? changedEntry : existing)
	}

	/**
	 * @param {number} projectId household account book
	 * @param {number} entryId fixed entry to delete
	 */
	async function removeEntry(projectId, entryId) {
		await deleteFixedEntry(projectId, entryId)
		entriesByProject.value[projectId] = entriesOf(projectId).filter((existing) => existing.id !== entryId)
	}

	return { entriesOf, loadEntries, addEntry, changeEntry, removeEntry }
})
