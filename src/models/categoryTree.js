/**
 * Turns the flat category list of the API into a tree; siblings are sorted by name.
 *
 * @param {Array<{id: number, parentId: number|null, name: string}>} categories flat list
 * @return {Array<{id: number, name: string, children: Array<object>}>} top level categories with nested children
 */
export function buildCategoryTree(categories) {
	return childrenOf(categories, null)
}

/**
 * @param {Array<{id: number, parentId: number|null, name: string}>} categories flat list
 * @param {number|null} parentId parent whose children are wanted
 */
function childrenOf(categories, parentId) {
	return categories
		.filter((category) => category.parentId === parentId)
		.sort((first, second) => first.name.localeCompare(second.name))
		.map((category) => ({ id: category.id, name: category.name, children: childrenOf(categories, category.id) }))
}

/**
 * @param {{children: Array<object>}} node category of the tree
 * @return {number} number of all subcategories at any depth
 */
export function countDescendants(node) {
	return node.children.reduce((count, child) => count + 1 + countDescendants(child), 0)
}
