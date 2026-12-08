import { defineComponent, h } from 'vue'

/**
 * Stands in for a vue-chartjs chart: jsdom has no canvas, so the test checks the data and options instead.
 *
 * @param {string} name Bar, Line or Pie
 */
function chartStub(name) {
	return defineComponent({ name, props: ['data', 'options'], render: () => h('div', { class: `chart-stub-${name}` }) })
}

export const Bar = chartStub('Bar')
export const Line = chartStub('Line')
export const Pie = chartStub('Pie')
