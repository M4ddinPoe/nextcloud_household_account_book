<template>
	<section class="dashboard-block" :class="{ 'dashboard-block--wide': wide }">
		<header v-if="title" class="dashboard-block__header">
			<h3>{{ title }}</h3>
			<slot name="actions" />
			<IconButton
				v-if="$slots.table"
				:label="isShowingTable ? t(APP_ID, 'Show chart') : t(APP_ID, 'Show as table')"
				@click="isShowingTable = !isShowingTable">
				<IconChartBar v-if="isShowingTable" :size="20" />
				<IconTable v-else :size="20" />
			</IconButton>
		</header>
		<p v-if="description" class="dashboard-block__description">
			{{ description }}
		</p>
		<slot v-if="isShowingTable" name="table" />
		<slot v-else />
	</section>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { ref } from 'vue'
import IconChartBar from 'vue-material-design-icons/ChartBar.vue'
import IconTable from 'vue-material-design-icons/Table.vue'
import IconButton from '../IconButton.vue'
import { APP_ID } from '../../appId.js'

defineProps({
	title: { type: String, default: '' },
	description: { type: String, default: '' },
	wide: { type: Boolean, default: false },
})

const isShowingTable = ref(false)
</script>

<style scoped lang="scss">
.dashboard-block {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 2);
	min-width: 0;
	padding: calc(var(--default-grid-baseline) * 3);
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius-large);
	background-color: var(--color-main-background);

	&--wide {
		grid-column: 1 / -1;
	}

	&__header {
		display: flex;
		align-items: center;
		gap: calc(var(--default-grid-baseline) * 2);

		h3 {
			flex: 1 1 auto;
			margin: 0;
		}
	}

	&__description {
		color: var(--color-text-maxcontrast);
	}
}
</style>
