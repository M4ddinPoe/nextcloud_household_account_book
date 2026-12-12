<template>
	<tr class="entry-row">
		<td v-if="isEditing" :colspan="COLUMN_COUNT">
			<EntryForm
				:entry="entry"
				:entryType="entry.type"
				:members="members"
				:categories="categories"
				:membership="membership"
				:saveEntry="(values) => saveEntry(entry.id, values)"
				@done="isEditing = false" />
		</td>
		<template v-else>
			<td>{{ entry.title }}</td>
			<td class="entry-row__secondary">
				{{ categoryName }}
			</td>
			<td class="entry-row__secondary">
				{{ memberName }}
			</td>
			<td class="entry-table__amount">
				{{ formatCents(entry.amountCents) }}
			</td>
			<td class="entry-table__actions">
				<div v-if="canEdit" class="entry-row__actions">
					<IconButton :label="t(APP_ID, 'Edit')" @click="isEditing = true">
						<IconPencil :size="20" />
					</IconButton>
					<IconButton :label="t(APP_ID, 'Delete')" @click="removeEntry(entry.id)">
						<IconDelete :size="20" />
					</IconButton>
				</div>
			</td>
		</template>
	</tr>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed, ref } from 'vue'
import IconDelete from 'vue-material-design-icons/Delete.vue'
import IconPencil from 'vue-material-design-icons/Pencil.vue'
import IconButton from '../IconButton.vue'
import EntryForm from './EntryForm.vue'
import { APP_ID } from '../../appId.js'
import { COLUMN_COUNT } from '../../models/entryTable.js'
import { formatCents } from '../../models/money.js'
import { canEditEntry } from '../../models/permissions.js'

const props = defineProps({
	entry: { type: Object, required: true },
	members: { type: Array, required: true },
	categories: { type: Array, required: true },
	membership: { type: Object, default: null },
	saveEntry: { type: Function, required: true },
	removeEntry: { type: Function, required: true },
})

const isEditing = ref(false)

const canEdit = computed(() => canEditEntry(props.membership, props.entry.payerMemberId))
const memberName = computed(() => props.members.find((member) => member.id === props.entry.payerMemberId)?.displayName
	?? t(APP_ID, 'Shared'))
const categoryName = computed(() => props.categories.find((category) => category.id === props.entry.categoryId)?.name ?? '')
</script>

<style scoped lang="scss">
.entry-row {
	&__secondary {
		color: var(--color-text-maxcontrast);
	}

	&__actions {
		display: flex;
		flex-wrap: nowrap;
		gap: var(--default-grid-baseline);
		width: max-content;
	}
}
</style>
