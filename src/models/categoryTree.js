/**
 * Turns the flat category list of the API into a tree; siblings keep their saved order.
 *
 * @param {Array<{id: number, parentId: number|null, name: string, sortOrder: number}>} categories flat list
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
		.sort((first, second) => first.sortOrder - second.sortOrder || first.id - second.id)
		.map((category) => ({ id: category.id, name: category.name, children: childrenOf(categories, category.id) }))
}

/**
 * @param {{children: Array<object>}} node category of the tree
 * @return {number} number of all subcategories at any depth
 */
export function countDescendants(node) {
	return node.children.reduce((count, child) => count + 1 + countDescendants(child), 0)
}

/**
 * Lists all categories in tree order with their depth, e.g. for an indented dropdown.
 *
 * @param {Array<{id: number, parentId: number|null, name: string}>} categories flat list
 * @return {Array<{id: number, label: string, depth: number}>} categories, each followed by its subcategories
 */
export function categoryOptions(categories) {
	return flattenTree(buildCategoryTree(categories), 0)
}

/**
 * @param {Array<{id: number, name: string, children: Array<object>}>} nodes categories of one level
 * @param {number} depth level of the nodes, 0 for top level categories
 */
function flattenTree(nodes, depth) {
	return nodes.flatMap((node) => [{ id: node.id, label: node.name, depth }, ...flattenTree(node.children, depth + 1)])
}
