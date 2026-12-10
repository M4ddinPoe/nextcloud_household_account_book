<template>
	<section class="expense-list">
		<h3 class="expense-list__heading">
			<span>{{ t(APP_ID, 'Expenses') }}</span>
			<span>{{ formatCents(totalCents) }}</span>
		</h3>
		<table class="expense-table">
			<colgroup>
				<col class="expense-table__date-column">
				<col>
				<col class="expense-table__category-column">
				<col class="expense-table__payer-column">
				<col class="expense-table__amount-column">
				<col class="expense-table__actions-column">
			</colgroup>
			<thead>
				<tr>
					<th scope="col">
						{{ t(APP_ID, 'Date') }}
					</th>
					<th scope="col">
						{{ t(APP_ID, 'Title') }}
					</th>
					<th scope="col">
						{{ t(APP_ID, 'Category') }}
					</th>
					<th scope="col">
						{{ t(APP_ID, 'Paid by') }}
					</th>
					<th scope="col" class="expense-table__amount">
						{{ t(APP_ID, 'Amount') }}
					</th>
					<th scope="col" class="expense-table__actions">
						<div v-if="canAddExpenses && !isAdding" class="expense-list__add-actions">
							<IconButton :label="t(APP_ID, 'Capture receipt')" @click="isCapturingReceipt = true">
								<IconReceiptText :size="20" />
							</IconButton>
							<IconButton :label="t(APP_ID, 'Add expense')" @click="isAdding = true">
								<IconPlus :size="20" />
							</IconButton>
						</div>
					</th>
				</tr>
			</thead>
			<tbody>
				<tr v-if="isAdding">
					<td :colspan="EXPENSE_COLUMN_COUNT">
						<ExpenseForm
							:key="newExpenseFormKey"
							:members="members"
							:categories="categories"
							:membership="membership"
							:saveExpense="(values) => saveExpense(null, values)"
							allowsAddingNext
							@done="isAdding = false"
							@next="newExpenseFormKey++" />
					</td>
				</tr>
				<tr v-if="expenses.length === 0 && !isAdding">
					<td :colspan="EXPENSE_COLUMN_COUNT" class="expense-table__empty">
						{{ t(APP_ID, 'No expenses in this period') }}
					</td>
				</tr>
				<ExpenseRow
					v-for="expense in expenses"
					:key="expense.id"
					:expense="expense"
					:members="members"
					:categories="categories"
					:membership="membership"
					:saveExpense="saveExpense"
					:removeExpense="removeExpense" />
			</tbody>
		</table>
		<ReceiptDialog
			v-if="isCapturingReceipt"
			:members="members"
			:categories="categories"
			:membership="membership"
			:saveExpense="(values) => saveExpense(null, values)"
			@close="isCapturingReceipt = false" />
	</section>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed, ref } from 'vue'
import IconPlus from 'vue-material-design-icons/Plus.vue'
import IconReceiptText from 'vue-material-design-icons/ReceiptText.vue'
import IconButton from '../IconButton.vue'
import ReceiptDialog from '../receipts/ReceiptDialog.vue'
import ExpenseForm from './ExpenseForm.vue'
import ExpenseRow from './ExpenseRow.vue'
import { APP_ID } from '../../appId.js'
import { EXPENSE_COLUMN_COUNT } from '../../models/expenseTable.js'
import { formatCents } from '../../models/money.js'
import { assignableMembers } from '../../models/permissions.js'

const props = defineProps({
	expenses: { type: Array, required: true },
	members: { type: Array, required: true },
	categories: { type: Array, required: true },
	membership: { type: Object, default: null },
	saveExpense: { type: Function, required: true },
	removeExpense: { type: Function, required: true },
})

const isAdding = ref(false)
const isCapturingReceipt = ref(false)
const newExpenseFormKey = ref(0)

const totalCents = computed(() => props.expenses.reduce((sum, expense) => sum + expense.amountCents, 0))
const canAddExpenses = computed(() => assignableMembers(props.membership, props.members).length > 0)
</script>

<style scoped lang="scss">
.expense-list {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 2);

	&__heading {
		display: flex;
		justify-content: space-between;
	}

	&__add-actions {
		display: flex;
		gap: var(--default-grid-baseline);
		width: max-content;
	}
}

$cell-padding: calc(var(--default-grid-baseline) * 2);

.expense-table {
	width: 100%;
	table-layout: fixed;
	border-collapse: collapse;

	&__date-column {
		width: 7.5em;
	}

	&__category-column,
	&__payer-column {
		width: 16%;
	}

	&__amount-column {
		width: 14%;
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
	:deep(.expense-table__amount) {
		text-align: end;
		font-variant-numeric: tabular-nums;
		white-space: nowrap;
	}

	&__actions,
	:deep(.expense-table__actions) {
		white-space: nowrap;
	}

	&__empty {
		color: var(--color-text-maxcontrast);
	}
}
</style>
