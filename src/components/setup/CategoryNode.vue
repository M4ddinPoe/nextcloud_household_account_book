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
				<IconButton :label="t(APP_ID, 'Move up')" :disabled="isFirst" @click="move('up')">
					<IconArrowUp :size="20" />
				</IconButton>
				<IconButton :label="t(APP_ID, 'Move down')" :disabled="isLast" @click="move('down')">
					<IconArrowDown :size="20" />
				</IconButton>
				<IconButton :label="t(APP_ID, 'Add subcategory')" @click="isAddingChild = true">
					<IconPlus :size="20" />
				</IconButton>
				<IconButton :label="t(APP_ID, 'Rename')" @click="isRenaming = true">
					<IconPencil :size="20" />
				</IconButton>
				<IconButton :label="t(APP_ID, 'Delete')" @click="remove">
					<IconDelete :size="20" />
				</IconButton>
			</template>
		</div>
		<ul class="category-node__children">
			<CategoryNode
				v-for="(child, index) in node.children"
				:key="child.id"
				:node="child"
				:projectId="projectId"
				:isAdmin="isAdmin"
				:isFirst="index === 0"
				:isLast="index === node.children.length - 1"
				@error="(error) => emit('error', error)" />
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
import IconArrowDown from 'vue-material-design-icons/ArrowDown.vue'
import IconArrowUp from 'vue-material-design-icons/ArrowUp.vue'
import IconDelete from 'vue-material-design-icons/Delete.vue'
import IconPencil from 'vue-material-design-icons/Pencil.vue'
import IconPlus from 'vue-material-design-icons/Plus.vue'
import IconButton from '../IconButton.vue'
import CategoryNameForm from './CategoryNameForm.vue'
import { APP_ID } from '../../appId.js'
import { countDescendants } from '../../models/categoryTree.js'
import { confirmAction } from '../../services/confirmation.js'
import { useCategoryStore } from '../../store/categories.js'
import { useFixedEntryStore } from '../../store/fixedEntries.js'

const props = defineProps({
	node: { type: Object, required: true },
	projectId: { type: Number, required: true },
	isAdmin: { type: Boolean, required: true },
	isFirst: { type: Boolean, default: false },
	isLast: { type: Boolean, default: false },
})

const emit = defineEmits(['error'])

const categoryStore = useCategoryStore()
const fixedEntryStore = useFixedEntryStore()
const isRenaming = ref(false)
const isAddingChild = ref(false)

/**
 * @return {string} confirmation question naming the number of subcategories that are deleted as well
 */
function deleteQuestion() {
	const subcategoryCount = countDescendants(props.node)
	return subcategoryCount === 0
		? t(APP_ID, 'Delete the category {name}? Its entries will be kept without a category.', { name: props.node.name })
		: n(
				APP_ID,
				'Delete the category {name} and its subcategory? Their entries will be kept without a category.',
				'Delete the category {name} and its %n subcategories? Their entries will be kept without a category.',
				subcategoryCount,
				{ name: props.node.name },
			)
}

/**
 * Moves the category one position among its siblings.
 *
 * @param {'up'|'down'} direction one position up or down
 */
async function move(direction) {
	try {
		await categoryStore.changeCategoryPosition(props.projectId, props.node.id, direction)
	} catch (error) {
		emit('error', error)
	}
}

/**
 * Deletes the category with all subcategories after confirmation; their entries lose the category.
 */
async function remove() {
	const isConfirmed = await confirmAction({ title: t(APP_ID, 'Delete category'), text: deleteQuestion(), confirmLabel: t(APP_ID, 'Delete'), severity: 'error' })
	if (!isConfirmed) {
		return
	}
	try {
		await categoryStore.removeCategory(props.projectId, props.node.id)
		await fixedEntryStore.loadEntries(props.projectId)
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
