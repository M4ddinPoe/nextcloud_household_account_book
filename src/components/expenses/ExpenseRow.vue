<template>
	<tr class="expense-row">
		<td v-if="isEditing" :colspan="EXPENSE_COLUMN_COUNT">
			<ExpenseForm
				:expense="expense"
				:members="members"
				:categories="categories"
				:membership="membership"
				:saveExpense="(values) => saveExpense(expense.id, values)"
				@done="isEditing = false" />
		</td>
		<template v-else>
			<td class="expense-row__secondary">
				{{ formatDay(expense.date) }}
			</td>
			<td>
				<div>{{ expense.title }}</div>
				<div class="expense-row__participants">
					{{ t(APP_ID, 'for {participants}', { participants }) }}
				</div>
			</td>
			<td class="expense-row__secondary">
				{{ categoryName }}
			</td>
			<td class="expense-row__secondary">
				{{ nameOf(expense.payerMemberId) }}
			</td>
			<td class="expense-table__amount">
				{{ formatCents(expense.amountCents) }}
			</td>
			<td class="expense-table__actions">
				<div v-if="canEdit" class="expense-row__actions">
					<IconButton :label="t(APP_ID, 'Edit')" @click="isEditing = true">
						<IconPencil :size="20" />
					</IconButton>
					<IconButton :label="t(APP_ID, 'Delete')" @click="confirmRemoval">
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
import ExpenseForm from './ExpenseForm.vue'
import { APP_ID } from '../../appId.js'
import { formatDay } from '../../models/dateFormat.js'
import { basisPointsToInputText, SPLIT_PERCENTAGE } from '../../models/expenseShares.js'
import { EXPENSE_COLUMN_COUNT } from '../../models/expenseTable.js'
import { formatCents } from '../../models/money.js'
import { canEditEntry } from '../../models/permissions.js'
import { confirmAction } from '../../services/confirmation.js'

const props = defineProps({
	expense: { type: Object, required: true },
	members: { type: Array, required: true },
	categories: { type: Array, required: true },
	membership: { type: Object, default: null },
	saveExpense: { type: Function, required: true },
	removeExpense: { type: Function, required: true },
})

const isEditing = ref(false)

const canEdit = computed(() => canEditEntry(props.membership, props.expense.payerMemberId))
const categoryName = computed(() => props.categories.find((category) => category.id === props.expense.categoryId)?.name ?? '')
const participants = computed(() => props.expense.shares
	.map((share) => props.expense.splitMode === SPLIT_PERCENTAGE
		? `${nameOf(share.memberId)} (${basisPointsToInputText(share.basisPoints)} %)`
		: nameOf(share.memberId))
	.join(', '))

/**
 * Deletes the expense with its shares after confirmation; there is no undo.
 */
async function confirmRemoval() {
	const isConfirmed = await confirmAction({
		title: t(APP_ID, 'Delete expense'),
		text: t(APP_ID, 'Delete the expense {title}? It cannot be restored.', { title: props.expense.title }),
		confirmLabel: t(APP_ID, 'Delete'),
		severity: 'error',
	})
	if (isConfirmed) {
		props.removeExpense(props.expense.id)
	}
}

/**
 * @param {number} memberId member of the household account book
 */
function nameOf(memberId) {
	return props.members.find((member) => member.id === memberId)?.displayName ?? ''
}
</script>

<style scoped lang="scss">
.expense-row {
	&__secondary,
	&__participants {
		color: var(--color-text-maxcontrast);
	}

	&__participants {
		font-size: 0.9em;
	}

	&__actions {
		display: flex;
		flex-wrap: nowrap;
		gap: var(--default-grid-baseline);
		width: max-content;
	}
}
</style>
