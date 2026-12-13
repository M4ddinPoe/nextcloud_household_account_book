<template>
	<section class="entry-section">
		<h3 class="entry-section__heading">
			<span>{{ heading }}</span>
			<span>{{ formatCents(totalCents) }}</span>
		</h3>
		<table class="entry-table">
			<colgroup>
				<col>
				<col class="entry-table__category-column">
				<col class="entry-table__member-column">
				<col class="entry-table__amount-column">
				<col class="entry-table__actions-column">
			</colgroup>
			<thead>
				<tr>
					<th scope="col">{{ t(APP_ID, 'Title') }}</th>
					<th scope="col">{{ t(APP_ID, 'Category') }}</th>
					<th scope="col">{{ isIncome(entryType) ? t(APP_ID, 'Member') : t(APP_ID, 'Paid by') }}</th>
					<th scope="col" class="entry-table__amount">
						{{ t(APP_ID, 'Amount') }}
					</th>
					<th scope="col" class="entry-table__actions">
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
import IconButton from '../IconButton.vue'
import EntryForm from './EntryForm.vue'
import EntryRow from './EntryRow.vue'
import { APP_ID } from '../../appId.js'
import { COLUMN_COUNT } from '../../models/entryTable.js'
import { isIncome } from '../../models/entryTypes.js'
import { formatCents } from '../../models/money.js'
import { assignableMembers } from '../../models/permissions.js'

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

const totalCents = computed(() => props.entries.reduce((sum, entry) => sum + (entry.portionCents ?? entry.amountCents), 0))
const canAddEntries = computed(() => assignableMembers(props.membership, props.members).length > 0)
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

// Same column widths in every section; the actions column fits two small icon buttons.
$cell-padding: calc(var(--default-grid-baseline) * 2);

.entry-table {
	width: 100%;
	table-layout: fixed;
	border-collapse: collapse;

	&__category-column {
		width: 22%;
	}

	&__member-column {
		width: 18%;
	}

	&__amount-column {
		width: 16%;
	}

	&__actions-column {
		width: calc(var(--clickable-area-small) * 2 + var(--default-grid-baseline) + #{$cell-padding} * 2 + 2px);
	}

	th,
	:deep(td) {
		padding: var(--default-grid-baseline) $cell-padding;
		border: 1px solid var(--color-border);
		text-align: start;
		vertical-align: middle;
		white-space: normal;
		overflow-wrap: anywhere;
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
		white-space: nowrap;
	}

	&__empty {
		color: var(--color-text-maxcontrast);
	}
}
</style>
