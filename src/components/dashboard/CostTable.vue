<template>
	<div class="cost-table">
		<table>
			<thead>
				<tr>
					<th scope="col">
						{{ rowHeading }}
					</th>
					<th v-for="column in columns" :key="column" scope="col">
						{{ column }}
					</th>
				</tr>
			</thead>
			<tbody>
				<tr v-for="row in rows" :key="row.key">
					<th scope="row">
						{{ row.label }}
					</th>
					<td v-for="(cents, index) in row.values" :key="index">
						{{ formatCents(cents) }}
					</td>
				</tr>
			</tbody>
		</table>
	</div>
</template>

<script setup>
import { formatCents } from '../../models/money.js'

defineProps({
	rowHeading: { type: String, required: true },
	columns: { type: Array, required: true },
	rows: { type: Array, required: true },
})
</script>

<style scoped lang="scss">
.cost-table {
	overflow-x: auto;

	table {
		width: 100%;
	}

	th, td {
		padding: var(--default-grid-baseline) calc(var(--default-grid-baseline) * 2);
		white-space: nowrap;
	}

	th {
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
</style>
