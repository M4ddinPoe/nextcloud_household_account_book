<template>
	<div class="monthly-costs-chart">
		<Bar
			:data="styledData"
			:options="options"
			:aria-label="ariaLabel"
			role="img" />
	</div>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed } from 'vue'
import { Bar } from 'vue-chartjs'
import { APP_ID } from '../../appId.js'
import { STACK_FIXED } from '../../models/dashboard/chartData.js'
import { formatCents, formatWholeCurrency } from '../../models/money.js'
import { baseChartOptions, valueScales } from './chartSetup.js'

const props = defineProps({
	chartData: { type: Object, required: true },
	theme: { type: Object, required: true },
})

const emit = defineEmits(['selectMonth'])

const BAR_MAX_THICKNESS_PX = 24
const SURFACE_GAP_PX = 2

const ariaLabel = t(APP_ID, 'Bar chart of the monthly costs per member. Choose a month to see its details.')

const styledData = computed(() => ({
	labels: props.chartData.labels,
	datasets: props.chartData.datasets.map((dataset) => ({
		...dataset,
		maxBarThickness: BAR_MAX_THICKNESS_PX,
		borderColor: props.theme.surface,
		borderWidth: { top: SURFACE_GAP_PX },
		borderSkipped: 'start',
	})),
}))

const options = computed(() => {
	const base = baseChartOptions(props.theme)
	return {
		...base,
		scales: stackedScales(),
		onClick: (event, elements) => elements.length > 0 && emit('selectMonth', elements[0].index),
		onHover: (event, elements) => {
			event.native.target.style.cursor = elements.length > 0 ? 'pointer' : 'default'
		},
		plugins: { ...base.plugins, legend: memberLegend(base.plugins.legend), tooltip: { ...base.plugins.tooltip, ...tooltipCallbacks() } },
	}
})

/**
 * Both axes stacked: the fixed and the variable stack stand side by side in every month.
 */
function stackedScales() {
	const scales = valueScales(props.theme, (value) => formatWholeCurrency(value))
	return { x: { ...scales.x, stacked: true }, y: { ...scales.y, stacked: true } }
}

/**
 * Every member appears in both stacks; the legend lists them once and toggles both stacks together.
 *
 * @param {object} legend legend options to extend
 */
function memberLegend(legend) {
	return {
		...legend,
		labels: {
			...legend.labels,
			filter: (item, data) => data.datasets.findIndex((dataset) => dataset.key === data.datasets[item.datasetIndex].key) === item.datasetIndex,
		},
		onClick: (event, item, chartLegend) => {
			const chart = chartLegend.chart
			const key = chart.data.datasets[item.datasetIndex].key
			const isVisible = chart.isDatasetVisible(item.datasetIndex)
			chart.data.datasets.forEach((dataset, index) => dataset.key === key && chart.setDatasetVisibility(index, !isVisible))
			chart.update()
		},
	}
}

/**
 * Values lead in the tooltip; the title names the month and whether the bar holds fixed or variable costs.
 */
function tooltipCallbacks() {
	return {
		filter: (item) => item.raw > 0,
		callbacks: {
			title: (items) => items.length === 0 ? '' : `${items[0].label} · ${stackName(items[0].dataset.stack)}`,
			label: (item) => `${formatCents(item.raw)} ${item.dataset.label}`,
		},
	}
}

/**
 * @param {string} stack STACK_FIXED or STACK_VARIABLE
 */
function stackName(stack) {
	return stack === STACK_FIXED ? t(APP_ID, 'Fixed costs') : t(APP_ID, 'Variable costs')
}
</script>

<style scoped lang="scss">
.monthly-costs-chart {
	position: relative;
	height: 320px;
}
</style>
