<template>
	<section class="balance">
		<h3>{{ t(APP_ID, 'Current balance') }}</h3>
		<ul v-if="payments.length > 0" class="balance__payments">
			<li v-for="payment in payments" :key="`${payment.fromMemberId}-${payment.toMemberId}`" class="balance__payment">
				<span>{{ t(APP_ID, '{debtor} owes {creditor}', { debtor: nameOf(payment.fromMemberId), creditor: nameOf(payment.toMemberId) }) }}</span>
				<strong>{{ formatCents(payment.cents) }}</strong>
			</li>
		</ul>
		<p v-else class="balance__settled">
			{{ t(APP_ID, 'All settled up') }}
		</p>
		<table class="balance__table">
			<thead>
				<tr>
					<th scope="col">
						{{ t(APP_ID, 'Member') }}
					</th>
					<th scope="col">
						{{ t(APP_ID, 'Paid') }}
					</th>
					<th scope="col">
						{{ t(APP_ID, 'Share') }}
					</th>
					<th scope="col">
						{{ t(APP_ID, 'Balance') }}
					</th>
				</tr>
			</thead>
			<tbody>
				<tr v-for="row in balances" :key="row.memberId">
					<th scope="row">
						{{ row.name }}
					</th>
					<td>{{ formatCents(row.paidCents) }}</td>
					<td>{{ formatCents(row.shareCents) }}</td>
					<td :class="balanceClass(row.balanceCents)">
						{{ formatCents(row.balanceCents) }}
					</td>
				</tr>
			</tbody>
		</table>
		<p class="balance__hint">
			{{ t(APP_ID, 'The balance includes all variable expenses, regardless of the selected period.') }}
		</p>
	</section>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed } from 'vue'
import { APP_ID } from '../../appId.js'
import { memberBalances, settlements } from '../../models/balances.js'
import { formatCents } from '../../models/money.js'

const props = defineProps({
	expenses: { type: Array, required: true },
	members: { type: Array, required: true },
})

const balances = computed(() => memberBalances(props.expenses, props.members))
const payments = computed(() => settlements(balances.value))

/**
 * @param {number} memberId member of the household account book
 */
function nameOf(memberId) {
	return props.members.find((member) => member.id === memberId)?.displayName ?? ''
}

/**
 * @param {number} cents balance in cents
 */
function balanceClass(cents) {
	if (cents === 0) {
		return ''
	}
	return cents < 0 ? 'balance__amount--negative' : 'balance__amount--positive'
}
</script>

<style scoped lang="scss">
.balance {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 2);
	padding: calc(var(--default-grid-baseline) * 3);
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius-large);
	background-color: var(--color-background-hover);

	&__payments {
		display: flex;
		flex-direction: column;
		gap: var(--default-grid-baseline);
	}

	&__payment {
		display: flex;
		justify-content: space-between;
		font-size: 1.1em;
	}

	&__settled,
	&__hint {
		color: var(--color-text-maxcontrast);
	}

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

		thead th {
			color: var(--color-text-maxcontrast);
			font-weight: normal;
		}

		thead th:not(:first-child) {
			text-align: end;
		}
	}

	&__amount--negative {
		color: var(--color-text-error, var(--color-error));
	}

	&__amount--positive {
		color: var(--color-text-success, var(--color-success));
	}
}
</style>
