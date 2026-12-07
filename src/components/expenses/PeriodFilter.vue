<template>
	<div class="period-filter">
		<div class="period-filter__types" role="radiogroup" :aria-label="t(APP_ID, 'Period')">
			<NcCheckboxRadioSwitch
				v-for="option in typeOptions"
				:key="option.type"
				:modelValue="period.type"
				:value="option.type"
				type="radio"
				name="expense-period-type"
				buttonVariant
				buttonVariantGrouped="horizontal"
				@update:modelValue="changeType">
				{{ option.label }}
			</NcCheckboxRadioSwitch>
		</div>
		<div class="period-filter__navigation">
			<IconButton :label="t(APP_ID, 'Previous period')" @click="period = shiftPeriod(period, -1)">
				<IconChevronLeft :size="20" />
			</IconButton>
			<span class="period-filter__label">{{ label }}</span>
			<IconButton :label="t(APP_ID, 'Next period')" @click="period = shiftPeriod(period, 1)">
				<IconChevronRight :size="20" />
			</IconButton>
		</div>
	</div>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed } from 'vue'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import IconChevronLeft from 'vue-material-design-icons/ChevronLeft.vue'
import IconChevronRight from 'vue-material-design-icons/ChevronRight.vue'
import IconButton from '../overview/IconButton.vue'
import { APP_ID } from '../../appId.js'
import { formatDayRange, formatMonth } from '../../models/dateFormat.js'
import { isInPeriod, isoWeekNumber, localIsoDate, PERIOD_MONTH, PERIOD_WEEK, PERIOD_YEAR, periodContaining, shiftPeriod } from '../../models/period.js'

const period = defineModel({ type: Object, required: true })

const typeOptions = [
	{ type: PERIOD_WEEK, label: t(APP_ID, 'Week') },
	{ type: PERIOD_MONTH, label: t(APP_ID, 'Month') },
	{ type: PERIOD_YEAR, label: t(APP_ID, 'Year') },
]

const label = computed(() => {
	const { type, start, end } = period.value
	if (type === PERIOD_WEEK) {
		return t(APP_ID, 'Week {week}, {range}', { week: isoWeekNumber(start), range: formatDayRange(start, end) })
	}
	return type === PERIOD_MONTH ? formatMonth(start) : start.slice(0, 4)
})

/**
 * Switches the period length and keeps today in view if it lies in the current period.
 *
 * @param {string} type PERIOD_WEEK, PERIOD_MONTH or PERIOD_YEAR
 */
function changeType(type) {
	const today = localIsoDate()
	period.value = periodContaining(type, isInPeriod(period.value, today) ? today : period.value.start)
}
</script>

<style scoped lang="scss">
.period-filter {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	justify-content: space-between;
	gap: calc(var(--default-grid-baseline) * 2);

	&__types {
		display: flex;
	}

	&__navigation {
		display: flex;
		align-items: center;
		gap: var(--default-grid-baseline);
	}

	&__label {
		min-width: 14em;
		text-align: center;
		font-weight: bold;
	}
}
</style>
