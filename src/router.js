import { createRouter, createWebHashHistory } from 'vue-router'
import CreateProjectView from './views/CreateProjectView.vue'
import DashboardView from './views/DashboardView.vue'
import OverviewView from './views/OverviewView.vue'
import SetupView from './views/SetupView.vue'
import VariableCostsView from './views/VariableCostsView.vue'
import { ROUTE_CREATE_PROJECT, ROUTE_DASHBOARD, ROUTE_OVERVIEW, ROUTE_SETUP, ROUTE_START, ROUTE_VARIABLE_COSTS } from './routeNames.js'
import { useProjectStore } from './store/projects.js'

/**
 * Sends the user to the first household account book or, without one, to the create page.
 */
function redirectFromStart() {
	const projectStore = useProjectStore()
	const firstProject = projectStore.firstProject
	return firstProject === null
		? { name: ROUTE_CREATE_PROJECT }
		: { name: ROUTE_DASHBOARD, params: { projectId: firstProject.id } }
}

/**
 * Prevents opening household account books the user is no member of.
 *
 * @param {import('vue-router').RouteLocationNormalized} route target route
 */
function requireKnownProject(route) {
	const projectStore = useProjectStore()
	return projectStore.projectById(Number(route.params.projectId)) === null ? { name: ROUTE_START } : true
}

const projectRouteProps = (route) => ({ projectId: Number(route.params.projectId) })

export const routes = [
	// Never rendered: the navigation guard forwards the start route once the projects are loaded.
	{ path: '/', name: ROUTE_START, component: () => null },
	{ path: '/new', name: ROUTE_CREATE_PROJECT, component: CreateProjectView },
	{ path: '/projects/:projectId(\\d+)/dashboard', name: ROUTE_DASHBOARD, component: DashboardView, props: projectRouteProps, beforeEnter: requireKnownProject },
	{ path: '/projects/:projectId(\\d+)/overview', name: ROUTE_OVERVIEW, component: OverviewView, props: projectRouteProps, beforeEnter: requireKnownProject },
	{ path: '/projects/:projectId(\\d+)/variable-costs', name: ROUTE_VARIABLE_COSTS, component: VariableCostsView, props: projectRouteProps, beforeEnter: requireKnownProject },
	{ path: '/projects/:projectId(\\d+)/setup', name: ROUTE_SETUP, component: SetupView, props: projectRouteProps, beforeEnter: requireKnownProject },
	{ path: '/:unknownPath(.*)', redirect: { name: ROUTE_START } },
]

/**
 * Creates the router; navigation waits until the household account books are loaded.
 * The start route forwards to the first household account book or the create page.
 *
 * @param {import('vue-router').RouterHistory} history browser history, hash based by default
 */
export function createAppRouter(history = createWebHashHistory()) {
	const router = createRouter({ history, routes })
	router.beforeEach(async (to) => {
		const projectStore = useProjectStore()
		if (!projectStore.hasLoaded) {
			await projectStore.loadProjects()
		}
		return to.name === ROUTE_START ? redirectFromStart() : true
	})
	return router
}
