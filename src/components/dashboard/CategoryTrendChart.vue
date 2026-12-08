<template>
	<div class="category-trend-chart">
		<Line
			:data="styledData"
			:options="options"
			:aria-label="t(APP_ID, 'Line chart of the monthly costs per category')"
			role="img" />
	</div>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed } from 'vue'
import { Line } from 'vue-chartjs'
import { APP_ID } from '../../appId.js'
import { formatCents, formatWholeCurrency } from '../../models/money.js'
import { baseChartOptions, valueScales } from './chartSetup.js'

const props = defineProps({
	chartData: { type: Object, required: true },
	theme: { type: Object, required: true },
})

const LINE_WIDTH_PX = 2
const POINT_RADIUS_PX = 4

const styledData = computed(() => ({
	labels: props.chartData.labels,
	datasets: props.chartData.datasets.map((dataset) => ({
		...dataset,
		borderWidth: LINE_WIDTH_PX,
		pointRadius: POINT_RADIUS_PX,
		pointHoverRadius: POINT_RADIUS_PX + 1,
		pointBorderWidth: LINE_WIDTH_PX,
		pointBorderColor: props.theme.surface,
		pointBackgroundColor: dataset.borderColor,
	})),
}))

const options = computed(() => {
	const base = baseChartOptions(props.theme)
	return {
		...base,
		interaction: { mode: 'index', intersect: false },
		scales: valueScales(props.theme, (value) => formatWholeCurrency(value)),
		plugins: {
			...base.plugins,
			tooltip: { ...base.plugins.tooltip, callbacks: { label: (item) => `${formatCents(item.raw)} ${item.dataset.label}` } },
		},
	}
})
</script>

<style scoped lang="scss">
.category-trend-chart {
	position: relative;
	height: 320px;
}
</style>
