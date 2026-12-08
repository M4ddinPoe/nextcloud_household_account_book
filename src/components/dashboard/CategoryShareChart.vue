<template>
	<p v-if="rows.length === 0" class="category-share__empty">
		{{ t(APP_ID, 'No costs in this period') }}
	</p>
	<div v-else class="category-share">
		<div class="category-share__chart">
			<Pie
				:data="chartData"
				:options="options"
				:aria-label="ariaLabel"
				role="img" />
		</div>
		<ul class="category-share__list">
			<li v-for="row in rows" :key="row.key" class="category-share__row">
				<span class="category-share__swatch" :style="{ backgroundColor: colorOf(row.key) }" />
				<span class="category-share__name">{{ nameOf(row.key) }}</span>
				<span class="category-share__amount">{{ formatCents(row.cents) }}</span>
				<span class="category-share__percent">{{ formatPercent(row.percent) }}</span>
			</li>
		</ul>
	</div>
</template>

<script setup>
import { getCanonicalLocale, t } from '@nextcloud/l10n'
import { computed } from 'vue'
import { Pie } from 'vue-chartjs'
import { APP_ID } from '../../appId.js'
import { shareChartData } from '../../models/dashboard/chartData.js'
import { formatCents } from '../../models/money.js'
import { baseChartOptions } from './chartSetup.js'

const props = defineProps({
	rows: { type: Array, required: true },
	nameOf: { type: Function, required: true },
	colorOf: { type: Function, required: true },
	ariaLabel: { type: String, required: true },
	theme: { type: Object, required: true },
})

const chartData = computed(() => {
	const data = shareChartData(props.rows, props.nameOf, props.colorOf)
	data.datasets[0].borderColor = props.theme.surface
	data.datasets[0].borderWidth = 2
	return data
})

const options = computed(() => {
	const base = baseChartOptions(props.theme)
	return {
		...base,
		plugins: {
			...base.plugins,
			legend: { display: false },
			tooltip: { ...base.plugins.tooltip, callbacks: { label: (item) => `${formatCents(item.raw)} (${formatPercent(props.rows[item.dataIndex].percent)})` } },
		},
	}
})

/**
 * @param {number} percent share with one decimal
 */
function formatPercent(percent) {
	return new Intl.NumberFormat(getCanonicalLocale(), { style: 'percent', maximumFractionDigits: 1 }).format(percent / 100)
}
</script>

<style scoped lang="scss">
.category-share {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: calc(var(--default-grid-baseline) * 4);

	&__chart {
		position: relative;
		width: 180px;
		height: 180px;
	}

	&__list {
		flex: 1 1 200px;
		display: flex;
		flex-direction: column;
		gap: var(--default-grid-baseline);
	}

	&__row {
		display: flex;
		align-items: center;
		gap: calc(var(--default-grid-baseline) * 2);
	}

	&__swatch {
		flex: 0 0 auto;
		width: 10px;
		height: 10px;
		border-radius: 2px;
	}

	&__name {
		flex: 1 1 auto;
	}

	&__amount,
	&__percent {
		font-variant-numeric: tabular-nums;
		text-align: end;
	}

	&__percent {
		min-width: 4em;
		color: var(--color-text-maxcontrast);
	}

	&__empty {
		color: var(--color-text-maxcontrast);
	}
}
</style>
