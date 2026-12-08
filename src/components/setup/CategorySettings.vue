<template>
	<section class="category-settings">
		<h3>{{ t(APP_ID, 'Categories') }}</h3>
		<NcNoteCard v-if="errorMessage" type="error" :text="errorMessage" />
		<p v-if="categoryTree.length === 0" class="category-settings__empty">
			{{ t(APP_ID, 'No categories yet') }}
		</p>
		<ul>
			<CategoryNode
				v-for="(node, index) in categoryTree"
				:key="node.id"
				:node="node"
				:projectId="projectId"
				:isAdmin="isAdmin"
				:isFirst="index === 0"
				:isLast="index === categoryTree.length - 1"
				@error="showError" />
		</ul>
		<CategoryNameForm
			v-if="isAdding"
			:label="t(APP_ID, 'Name of the category')"
			:saveName="(name) => categoryStore.addCategory(projectId, null, name)"
			@done="isAdding = false" />
		<IconButton v-else-if="isAdmin" :label="t(APP_ID, 'Add category')" @click="isAdding = true">
			<IconPlus :size="20" />
		</IconButton>
	</section>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed, ref, watch } from 'vue'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import IconPlus from 'vue-material-design-icons/Plus.vue'
import IconButton from '../IconButton.vue'
import CategoryNameForm from './CategoryNameForm.vue'
import CategoryNode from './CategoryNode.vue'
import { APP_ID } from '../../appId.js'
import { buildCategoryTree } from '../../models/categoryTree.js'
import { useCategoryStore } from '../../store/categories.js'

const props = defineProps({
	projectId: { type: Number, required: true },
	isAdmin: { type: Boolean, required: true },
})

const categoryStore = useCategoryStore()
const isAdding = ref(false)
const errorMessage = ref('')

const categoryTree = computed(() => buildCategoryTree(categoryStore.categoriesOf(props.projectId)))

watch(() => props.projectId, async (projectId) => {
	errorMessage.value = ''
	try {
		await categoryStore.loadCategories(projectId)
	} catch (error) {
		showError(error)
	}
}, { immediate: true })

/**
 * @param {object} error failed request
 */
function showError(error) {
	errorMessage.value = error.response?.data?.message ?? t(APP_ID, 'The categories could not be loaded or changed.')
}
</script>

<style scoped lang="scss">
.category-settings {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 2);

	&__empty {
		color: var(--color-text-maxcontrast);
	}
}
</style>
