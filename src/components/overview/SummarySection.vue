<template>
	<section class="summary">
		<h3>{{ t(APP_ID, 'Monthly summary') }}</h3>
		<table class="summary__table">
			<tbody>
				<tr v-for="row in totalRows" :key="row.label">
					<th scope="row">
						{{ row.label }}
					</th>
					<td>{{ formatCents(row.cents) }}</td>
				</tr>
				<tr class="summary__balance">
					<th scope="row">
						{{ t(APP_ID, 'Balance per month') }}
					</th>
					<td :class="balanceClass(totals.balanceCents)">
						{{ formatCents(totals.balanceCents) }}
					</td>
				</tr>
			</tbody>
		</table>
		<h4>{{ t(APP_ID, 'Per member') }}</h4>
		<table class="summary__table">
			<thead>
				<tr>
					<th scope="col">{{ t(APP_ID, 'Member') }}</th>
					<th scope="col">{{ t(APP_ID, 'Income') }}</th>
					<th scope="col">{{ t(APP_ID, 'Expenses') }}</th>
					<th scope="col">{{ t(APP_ID, 'Balance') }}</th>
				</tr>
			</thead>
			<tbody>
				<tr v-for="row in memberRows" :key="row.key">
					<th scope="row">
						{{ row.name }}
					</th>
					<td>{{ formatCents(row.incomeCents) }}</td>
					<td>{{ formatCents(row.expenseCents) }}</td>
					<td :class="balanceClass(row.balanceCents)">
						{{ formatCents(row.balanceCents) }}
					</td>
				</tr>
			</tbody>
		</table>
		<p class="summary__hint">
			{{ t(APP_ID, 'Quarterly amounts are divided by 3, yearly amounts by 12.') }}
		</p>
	</section>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed } from 'vue'
import { APP_ID } from '../../appId.js'
import { ENTRY_TYPE_INCOME, ENTRY_TYPE_MONTHLY_EXPENSE, ENTRY_TYPE_QUARTERLY_EXPENSE, ENTRY_TYPE_YEARLY_EXPENSE } from '../../models/entryTypes.js'
import { formatCents } from '../../models/money.js'
import { monthlyCentsOfType, monthlyTotals, monthlyTotalsPerMember } from '../../models/summary.js'

const props = defineProps({
	entries: { type: Array, required: true },
	members: { type: Array, required: true },
})

const totals = computed(() => monthlyTotals(props.entries))
const totalRows = computed(() => [
	{ label: t(APP_ID, 'Income'), cents: monthlyCentsOfType(props.entries, ENTRY_TYPE_INCOME) },
	{ label: t(APP_ID, 'Monthly expenses'), cents: monthlyCentsOfType(props.entries, ENTRY_TYPE_MONTHLY_EXPENSE) },
	{ label: t(APP_ID, 'Quarterly expenses per month'), cents: monthlyCentsOfType(props.entries, ENTRY_TYPE_QUARTERLY_EXPENSE) },
	{ label: t(APP_ID, 'Yearly expenses per month'), cents: monthlyCentsOfType(props.entries, ENTRY_TYPE_YEARLY_EXPENSE) },
])
const memberRows = computed(() => monthlyTotalsPerMember(props.entries, props.members, t(APP_ID, 'Shared')))

/**
 * @param {number} cents balance in cents
 */
function balanceClass(cents) {
	return cents < 0 ? 'summary__amount--negative' : 'summary__amount--positive'
}
</script>

<style scoped lang="scss">
.summary {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 2);

	&__table {
		width: 100%;

		th, td {
			padding: var(--default-grid-baseline) calc(var(--default-grid-baseline) * 2);
			text-align: start;
		}

		td {
			text-align: end;
			font-variant-numeric: tabular-nums;
		}
	}

	&__balance {
		font-weight: bold;
		border-top: 1px solid var(--color-border);
	}

	&__amount--negative {
		color: var(--color-text-error, var(--color-error));
	}

	&__amount--positive {
		color: var(--color-text-success, var(--color-success));
	}

	&__hint {
		color: var(--color-text-maxcontrast);
	}
}
</style>
