<template>
	<NcAppNavigation :ariaLabel="t(APP_ID, 'Household account book navigation')">
		<div class="project-navigation__switcher">
			<NcSelect
				:modelValue="selectedOption"
				:options="projectOptions"
				:clearable="false"
				:inputLabel="t(APP_ID, 'Household account book')"
				@update:modelValue="switchProject" />
		</div>
		<template #list>
			<NcAppNavigationItem
				:name="t(APP_ID, 'Dashboard')"
				:to="{ name: ROUTE_DASHBOARD, params: { projectId: project.id } }" />
			<NcAppNavigationItem
				:name="t(APP_ID, 'Fixed costs')"
				:to="{ name: ROUTE_OVERVIEW, params: { projectId: project.id } }" />
			<NcAppNavigationItem
				:name="t(APP_ID, 'Variable costs')"
				:to="{ name: ROUTE_VARIABLE_COSTS, params: { projectId: project.id } }" />
		</template>
		<template #footer>
			<NcAppNavigationItem
				:name="t(APP_ID, 'Setup')"
				:to="{ name: ROUTE_SETUP, params: { projectId: project.id } }">
				<template #icon>
					<IconCog :size="20" />
				</template>
			</NcAppNavigationItem>
		</template>
	</NcAppNavigation>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import NcAppNavigation from '@nextcloud/vue/components/NcAppNavigation'
import NcAppNavigationItem from '@nextcloud/vue/components/NcAppNavigationItem'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import IconCog from 'vue-material-design-icons/Cog.vue'
import { APP_ID } from '../appId.js'
import { ROUTE_CREATE_PROJECT, ROUTE_DASHBOARD, ROUTE_OVERVIEW, ROUTE_SETUP, ROUTE_VARIABLE_COSTS } from '../routeNames.js'
import { useProjectStore } from '../store/projects.js'

const props = defineProps({
	project: { type: Object, required: true },
})

const NEW_PROJECT_OPTION_ID = 'new'

const projectStore = useProjectStore()
const route = useRoute()
const router = useRouter()

const projectOptions = computed(() => [
	...projectStore.projects.map((project) => ({ id: project.id, label: project.title })),
	{ id: NEW_PROJECT_OPTION_ID, label: t(APP_ID, 'New household account book') },
])
const selectedOption = computed(() => projectOptions.value.find((option) => option.id === props.project.id))

/**
 * Opens the chosen household account book on the same page, or the create page.
 *
 * @param {{id: number|string}} option chosen entry of the dropdown
 */
function switchProject(option) {
	if (option.id === NEW_PROJECT_OPTION_ID) {
		router.push({ name: ROUTE_CREATE_PROJECT })
		return
	}
	router.push({ name: route.name, params: { projectId: option.id } })
}
</script>

<style scoped lang="scss">
.project-navigation__switcher {
	padding: calc(var(--default-grid-baseline) * 2);
}
</style>
