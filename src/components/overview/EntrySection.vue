<template>
	<section class="entry-section">
		<h3 class="entry-section__heading">
			<span>{{ heading }}</span>
			<span>{{ formatCents(totalCents) }}</span>
		</h3>
		<table class="entry-table">
			<thead>
				<tr>
					<th>{{ t(APP_ID, 'Title') }}</th>
					<th>{{ t(APP_ID, 'Category') }}</th>
					<th>{{ t(APP_ID, 'Member') }}</th>
					<th class="entry-table__amount">
						{{ t(APP_ID, 'Amount') }}
					</th>
					<th class="entry-table__actions">
						<IconButton v-if="canAddEntries && !isAdding" :label="t(APP_ID, 'Add entry')" @click="isAdding = true">
							<IconPlus :size="20" />
						</IconButton>
					</th>
				</tr>
			</thead>
			<tbody>
				<tr v-if="entries.length === 0 && !isAdding">
					<td :colspan="COLUMN_COUNT" class="entry-table__empty">
						{{ t(APP_ID, 'No entries yet') }}
					</td>
				</tr>
				<EntryRow
					v-for="entry in entries"
					:key="entry.id"
					:entry="entry"
					:members="members"
					:categories="categories"
					:membership="membership"
					:saveEntry="saveEntry"
					:removeEntry="removeEntry" />
				<tr v-if="isAdding">
					<td :colspan="COLUMN_COUNT">
						<EntryForm
							:entryType="entryType"
							:members="members"
							:categories="categories"
							:membership="membership"
							:saveEntry="(values) => saveEntry(null, values)"
							@done="isAdding = false" />
					</td>
				</tr>
			</tbody>
		</table>
	</section>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed, ref } from 'vue'
import IconPlus from 'vue-material-design-icons/Plus.vue'
import EntryForm from './EntryForm.vue'
import EntryRow from './EntryRow.vue'
import IconButton from './IconButton.vue'
import { APP_ID } from '../../appId.js'
import { COLUMN_COUNT } from '../../models/entryTable.js'
import { formatCents } from '../../models/money.js'
import { assignableMembers, canAssignSharedEntries } from '../../models/permissions.js'

const props = defineProps({
	heading: { type: String, required: true },
	entryType: { type: String, required: true },
	entries: { type: Array, required: true },
	members: { type: Array, required: true },
	categories: { type: Array, required: true },
	membership: { type: Object, default: null },
	saveEntry: { type: Function, required: true },
	removeEntry: { type: Function, required: true },
})

const isAdding = ref(false)

const totalCents = computed(() => props.entries.reduce((sum, entry) => sum + entry.amountCents, 0))
const canAddEntries = computed(() => canAssignSharedEntries(props.membership)
	|| assignableMembers(props.membership, props.members).length > 0)
</script>

<style scoped lang="scss">
.entry-section {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 2);

	&__heading {
		display: flex;
		justify-content: space-between;
	}
}

.entry-table {
	width: 100%;
	border-collapse: collapse;

	th,
	:deep(td) {
		padding: var(--default-grid-baseline) calc(var(--default-grid-baseline) * 2);
		border: 1px solid var(--color-border);
		text-align: start;
		vertical-align: middle;
	}

	th {
		color: var(--color-text-maxcontrast);
		font-weight: normal;
	}

	&__amount,
	:deep(.entry-table__amount) {
		text-align: end;
		font-variant-numeric: tabular-nums;
		white-space: nowrap;
	}

	&__actions,
	:deep(.entry-table__actions) {
		width: 1%;
		white-space: nowrap;
	}

	&__empty {
		color: var(--color-text-maxcontrast);
	}
}
</style>
