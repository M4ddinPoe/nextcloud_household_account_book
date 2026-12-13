<template>
	<div v-if="project" class="overview">
		<h2>{{ t(APP_ID, 'Fixed costs') }}: {{ project.title }}</h2>
		<NcNoteCard v-if="hasLoadError" type="error" :text="t(APP_ID, 'The entries could not be loaded.')" />
		<MemberFilter v-if="project.members.length > 1" v-model="filterMemberId" :members="project.members" />
		<EntrySection
			v-for="section in sections"
			:key="section.entryType"
			:heading="section.heading"
			:entryType="section.entryType"
			:entries="visibleEntries.filter((entry) => entry.type === section.entryType)"
			:members="project.members"
			:categories="categories"
			:membership="membership"
			:saveEntry="saveEntry"
			:removeEntry="removeEntry" />
		<SummarySection :entries="entries" :members="project.members" />
	</div>
</template>

<script setup>
import { getCurrentUser } from '@nextcloud/auth'
import { t } from '@nextcloud/l10n'
import { computed, ref, watch } from 'vue'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import EntrySection from '../components/overview/EntrySection.vue'
import MemberFilter from '../components/overview/MemberFilter.vue'
import SummarySection from '../components/overview/SummarySection.vue'
import { APP_ID } from '../appId.js'
import { ENTRY_TYPE_INCOME, ENTRY_TYPE_MONTHLY_EXPENSE, ENTRY_TYPE_QUARTERLY_EXPENSE, ENTRY_TYPE_YEARLY_EXPENSE } from '../models/entryTypes.js'
import { entriesWithPortion } from '../models/fixedEntryFilter.js'
import { findMembership } from '../models/permissions.js'
import { useCategoryStore } from '../store/categories.js'
import { useFixedEntryStore } from '../store/fixedEntries.js'
import { useProjectStore } from '../store/projects.js'

const props = defineProps({
	projectId: { type: Number, required: true },
})

const projectStore = useProjectStore()
const fixedEntryStore = useFixedEntryStore()
const categoryStore = useCategoryStore()
const hasLoadError = ref(false)
const filterMemberId = ref(null)

const sections = [
	{ entryType: ENTRY_TYPE_INCOME, heading: t(APP_ID, 'Income') },
	{ entryType: ENTRY_TYPE_MONTHLY_EXPENSE, heading: t(APP_ID, 'Monthly expenses') },
	{ entryType: ENTRY_TYPE_QUARTERLY_EXPENSE, heading: t(APP_ID, 'Quarterly expenses') },
	{ entryType: ENTRY_TYPE_YEARLY_EXPENSE, heading: t(APP_ID, 'Yearly expenses') },
]

const project = computed(() => projectStore.projectById(props.projectId))
const membership = computed(() => findMembership(project.value, getCurrentUser()?.uid))
const entries = computed(() => fixedEntryStore.entriesOf(props.projectId))
const visibleEntries = computed(() => entriesWithPortion(entries.value, filterMemberId.value))
const categories = computed(() => categoryStore.categoriesOf(props.projectId))

watch(() => props.projectId, async (projectId) => {
	filterMemberId.value = null
	hasLoadError.value = false
	try {
		await Promise.all([fixedEntryStore.loadEntries(projectId), categoryStore.loadCategories(projectId)])
	} catch {
		hasLoadError.value = true
	}
}, { immediate: true })

/**
 * @param {number|null} entryId entry to change, null for a new entry
 * @param {object} values title, amount, type and member of the entry
 */
function saveEntry(entryId, values) {
	return entryId === null
		? fixedEntryStore.addEntry(props.projectId, values)
		: fixedEntryStore.changeEntry(props.projectId, entryId, values)
}

/**
 * @param {number} entryId entry to delete
 */
function removeEntry(entryId) {
	return fixedEntryStore.removeEntry(props.projectId, entryId)
}
</script>

<style scoped lang="scss">
.overview {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 6);
	max-width: 900px;
	margin: 0 auto;
	padding: calc(var(--default-grid-baseline) * 4);
}
</style>
