<template>
	<div class="month-details">
		<table class="month-details__table">
			<thead>
				<tr>
					<th scope="col">
						{{ t(APP_ID, 'Member') }}
					</th>
					<th scope="col" class="month-details__amount">
						{{ t(APP_ID, 'Fixed costs') }}
					</th>
					<th scope="col" class="month-details__amount">
						{{ t(APP_ID, 'Variable costs') }}
					</th>
					<th scope="col" class="month-details__amount">
						{{ t(APP_ID, 'Total') }}
					</th>
				</tr>
			</thead>
			<tbody>
				<tr v-for="row in memberCosts" :key="row.key">
					<th scope="row">
						{{ row.name }}
					</th>
					<td class="month-details__amount">
						{{ formatCents(row.fixedCents) }}
					</td>
					<td class="month-details__amount">
						{{ formatCents(row.variableCents) }}
					</td>
					<td class="month-details__amount">
						{{ formatCents(row.fixedCents + row.variableCents) }}
					</td>
				</tr>
			</tbody>
		</table>
		<h4>{{ t(APP_ID, 'Variable expenses') }}</h4>
		<ul v-if="expenses.length > 0" class="month-details__expenses">
			<li v-for="expense in sortedExpenses" :key="expense.id" class="month-details__expense">
				<span class="month-details__secondary">{{ formatDay(expense.date) }}</span>
				<span class="month-details__title">{{ expense.title }}</span>
				<span class="month-details__secondary">{{ nameOfMember(expense.payerMemberId) }}</span>
				<span class="month-details__amount">{{ formatCents(expense.amountCents) }}</span>
			</li>
		</ul>
		<p v-else class="month-details__secondary">
			{{ t(APP_ID, 'No variable expenses in this month') }}
		</p>
	</div>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed } from 'vue'
import { APP_ID } from '../../appId.js'
import { formatDay } from '../../models/dateFormat.js'
import { formatCents } from '../../models/money.js'

const props = defineProps({
	memberCosts: { type: Array, required: true },
	expenses: { type: Array, required: true },
	nameOfMember: { type: Function, required: true },
})

const sortedExpenses = computed(() => [...props.expenses].sort((first, second) => first.date.localeCompare(second.date)))
</script>

<style scoped lang="scss">
.month-details {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 2);

	&__table {
		width: 100%;
		border-collapse: collapse;

		th,
		td {
			padding: var(--default-grid-baseline) calc(var(--default-grid-baseline) * 2);
			border-bottom: 1px solid var(--color-border);
			text-align: start;
		}

		thead th {
			color: var(--color-text-maxcontrast);
			font-weight: normal;
		}
	}

	&__expenses {
		display: flex;
		flex-direction: column;
	}

	&__expense {
		display: grid;
		grid-template-columns: 6em 1fr auto 7em;
		gap: calc(var(--default-grid-baseline) * 2);
		padding: var(--default-grid-baseline) 0;
		border-bottom: 1px solid var(--color-border);
	}

	&__title {
		overflow-wrap: anywhere;
	}

	&__secondary {
		color: var(--color-text-maxcontrast);
	}

	&__amount,
	&__table &__amount {
		text-align: end;
		font-variant-numeric: tabular-nums;
		white-space: nowrap;
	}
}
</style>
