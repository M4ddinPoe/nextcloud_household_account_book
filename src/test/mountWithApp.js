import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createMemoryHistory } from 'vue-router'
import { createAppRouter } from '../router.js'

/**
 * Mounts a component with pinia and the app router, starting at the given path.
 *
 * @param {object} component component under test
 * @param {{path?: string, props?: object}} options start path and component props
 */
export async function mountWithApp(component, { path = '/', props = {} } = {}) {
	document.body.innerHTML = '<div id="skip-actions"></div>'
	const pinia = createPinia()
	setActivePinia(pinia)
	const router = createAppRouter(createMemoryHistory())
	await router.push(path)
	await router.isReady()
	const wrapper = mount(component, { props, attachTo: document.body, global: { plugins: [pinia, router] } })
	await flushPromises()
	return { wrapper, router }
}
