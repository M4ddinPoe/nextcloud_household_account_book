<template>
	<NcSelect
		v-model="selectedOption"
		:options="options"
		:inputLabel="t(APP_ID, 'Category')"
		:placeholder="t(APP_ID, 'No category')"
		clearable>
		<template #option="option">
			<span class="category-option" :style="{ paddingInlineStart: `${option.depth * INDENT_PER_LEVEL_PX}px` }">
				{{ option.label }}
			</span>
		</template>
	</NcSelect>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed } from 'vue'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import { APP_ID } from '../../appId.js'
import { categoryOptions } from '../../models/categoryTree.js'

const categoryId = defineModel({ type: Number, default: null })

const props = defineProps({
	categories: { type: Array, required: true },
})

const INDENT_PER_LEVEL_PX = 16

const options = computed(() => categoryOptions(props.categories))
const selectedOption = computed({
	get: () => options.value.find((option) => option.id === categoryId.value) ?? null,
	set: (option) => {
		categoryId.value = option?.id ?? null
	},
})
</script>
