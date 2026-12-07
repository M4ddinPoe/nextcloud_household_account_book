<template>
	<li class="category-node">
		<CategoryNameForm
			v-if="isRenaming"
			:label="t(APP_ID, 'Category name')"
			:initialName="node.name"
			:saveName="(name) => categoryStore.changeCategoryName(projectId, node.id, name)"
			@done="isRenaming = false" />
		<div v-else class="category-node__row">
			<span class="category-node__name">{{ node.name }}</span>
			<template v-if="isAdmin">
				<NcButton variant="tertiary" @click="isAddingChild = true">
					{{ t(APP_ID, 'Add subcategory') }}
				</NcButton>
				<NcButton variant="tertiary" @click="isRenaming = true">
					{{ t(APP_ID, 'Rename') }}
				</NcButton>
				<NcButton variant="tertiary" @click="remove">
					{{ t(APP_ID, 'Delete') }}
				</NcButton>
			</template>
		</div>
		<ul class="category-node__children">
			<CategoryNode
				v-for="child in node.children"
				:key="child.id"
				:node="child"
				:projectId="projectId"
				:isAdmin="isAdmin" />
			<li v-if="isAddingChild">
				<CategoryNameForm
					:label="t(APP_ID, 'Name of the subcategory')"
					:saveName="(name) => categoryStore.addCategory(projectId, node.id, name)"
					@done="isAddingChild = false" />
			</li>
		</ul>
	</li>
</template>

<script setup>
import { n, t } from '@nextcloud/l10n'
import { ref } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import CategoryNameForm from './CategoryNameForm.vue'
import { APP_ID } from '../../appId.js'
import { countDescendants } from '../../models/categoryTree.js'
import { useCategoryStore } from '../../store/categories.js'

const props = defineProps({
	node: { type: Object, required: true },
	projectId: { type: Number, required: true },
	isAdmin: { type: Boolean, required: true },
})

const emit = defineEmits(['error'])

const categoryStore = useCategoryStore()
const isRenaming = ref(false)
const isAddingChild = ref(false)

/**
 * Deletes the category with all subcategories after confirmation.
 */
async function remove() {
	const subcategoryCount = countDescendants(props.node)
	const question = subcategoryCount === 0
		? t(APP_ID, 'Delete the category {name}?', { name: props.node.name })
		: n(APP_ID, 'Delete the category {name} and its subcategory?', 'Delete the category {name} and its %n subcategories?', subcategoryCount, { name: props.node.name })
	if (!window.confirm(question)) {
		return
	}
	try {
		await categoryStore.removeCategory(props.projectId, props.node.id)
	} catch (error) {
		emit('error', error)
	}
}
</script>

<style scoped lang="scss">
.category-node {
	&__row {
		display: flex;
		align-items: center;
		gap: calc(var(--default-grid-baseline) * 2);
	}

	&__name {
		flex: 1 1 auto;
	}

	&__children {
		padding-inline-start: calc(var(--default-grid-baseline) * 6);
	}
}
</style>
