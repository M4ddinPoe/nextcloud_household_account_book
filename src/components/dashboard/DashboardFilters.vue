<template>
	<div class="dashboard-filters">
		<div class="dashboard-filters__counts" role="radiogroup" :aria-label="t(APP_ID, 'Number of months')">
			<NcCheckboxRadioSwitch
				v-for="count in MONTH_COUNTS"
				:key="count"
				:modelValue="String(monthCount)"
				:value="String(count)"
				type="radio"
				name="dashboard-month-count"
				buttonVariant
				buttonVariantGrouped="horizontal"
				@update:modelValue="monthCount = Number($event)">
				{{ n(APP_ID, '%n month', '%n months', count) }}
			</NcCheckboxRadioSwitch>
		</div>
		<div class="dashboard-filters__navigation">
			<IconButton :label="t(APP_ID, 'Previous month')" @click="lastMonth = shiftMonth(lastMonth, -1)">
				<IconChevronLeft :size="20" />
			</IconButton>
			<span class="dashboard-filters__label">{{ rangeLabel }}</span>
			<IconButton :label="t(APP_ID, 'Next month')" :disabled="lastMonth >= currentMonth" @click="lastMonth = shiftMonth(lastMonth, 1)">
				<IconChevronRight :size="20" />
			</IconButton>
		</div>
		<NcSelect
			class="dashboard-filters__categories"
			:modelValue="selectedOptions"
			:options="categoryOptions"
			:selectable="() => selectedKeys.length < SLOT_COUNT"
			multiple
			:inputLabel="t(APP_ID, 'Categories shown separately')"
			@update:modelValue="selectedKeys = $event.map((option) => option.id)" />
	</div>
</template>

<script setup>
import { n, t } from '@nextcloud/l10n'
import { computed } from 'vue'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import IconChevronLeft from 'vue-material-design-icons/ChevronLeft.vue'
import IconChevronRight from 'vue-material-design-icons/ChevronRight.vue'
import IconButton from '../IconButton.vue'
import { APP_ID } from '../../appId.js'
import { SLOT_COUNT } from '../../models/dashboard/chartColors.js'
import { firstDayOf, monthOf, shiftMonth } from '../../models/dashboard/months.js'
import { formatMonth } from '../../models/dateFormat.js'
import { localIsoDate } from '../../models/period.js'

const monthCount = defineModel('monthCount', { type: Number, required: true })

const lastMonth = defineModel('lastMonth', { type: String, required: true })

const selectedKeys = defineModel('selectedKeys', { type: Array, required: true })

const props = defineProps({
	categoryOptions: { type: Array, required: true },
})

const MONTH_COUNTS = [3, 6, 12]

const currentMonth = monthOf(localIsoDate())
const rangeLabel = computed(() => `${formatMonth(firstDayOf(shiftMonth(lastMonth.value, 1 - monthCount.value)))} – ${formatMonth(firstDayOf(lastMonth.value))}`)
const selectedOptions = computed(() => selectedKeys.value
	.map((key) => props.categoryOptions.find((option) => option.id === key))
	.filter(Boolean))
</script>

<style scoped lang="scss">
.dashboard-filters {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: calc(var(--default-grid-baseline) * 3);

	&__counts,
	&__navigation {
		display: flex;
		align-items: center;
		gap: var(--default-grid-baseline);
	}

	&__label {
		min-width: 16em;
		text-align: center;
		font-weight: bold;
	}

	&__categories {
		flex: 1 1 20em;
	}
}
</style>
