import { ArcElement, BarElement, CategoryScale, Chart, Legend, LinearScale, LineElement, PointElement, Tooltip } from 'chart.js'

Chart.register(ArcElement, BarElement, CategoryScale, Legend, LinearScale, LineElement, PointElement, Tooltip)

const DARK_BACKGROUND_LUMINANCE = 0.5

/**
 * @param {string} name CSS custom property of the Nextcloud theme
 * @param {string} fallback value when the property is not set, e.g. in tests
 */
function themeValue(name, fallback) {
	return getComputedStyle(document.body).getPropertyValue(name).trim() || fallback
}

/**
 * @param {string} color hex color like "#171717"
 * @return {number} relative brightness between 0 and 1
 */
function brightness(color) {
	const match = /^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})/i.exec(color)
	if (!match) {
		return 1
	}
	const [red, green, blue] = match.slice(1).map((part) => parseInt(part, 16) / 255)
	return 0.2126 * red + 0.7152 * green + 0.0722 * blue
}

/**
 * Colors of the current Nextcloud theme for chart text, grid and the gaps between marks.
 * Text never takes a series color, it always uses the theme's text colors.
 *
 * @return {{isDark: boolean, surface: string, text: string, secondaryText: string, grid: string, fontFamily: string}} chart chrome
 */
export function chartTheme() {
	const surface = themeValue('--color-main-background', '#ffffff')
	return {
		isDark: brightness(surface) < DARK_BACKGROUND_LUMINANCE,
		surface,
		text: themeValue('--color-main-text', '#222222'),
		secondaryText: themeValue('--color-text-maxcontrast', '#6b6b6b'),
		grid: themeValue('--color-border', '#e7e7e7'),
		fontFamily: getComputedStyle(document.body).fontFamily || 'sans-serif',
	}
}

/**
 * Options every chart of the dashboard shares: theme colors, legend and tooltip style.
 *
 * @param {ReturnType<typeof chartTheme>} theme result of chartTheme
 */
export function baseChartOptions(theme) {
	return {
		responsive: true,
		maintainAspectRatio: false,
		color: theme.secondaryText,
		font: { family: theme.fontFamily },
		plugins: {
			legend: { position: 'bottom', labels: { color: theme.secondaryText, usePointStyle: true, boxWidth: 8, boxHeight: 8 } },
			tooltip: { titleColor: theme.text, bodyColor: theme.text, backgroundColor: theme.surface, borderColor: theme.grid, borderWidth: 1, boxPadding: 4 },
		},
	}
}

/**
 * @param {ReturnType<typeof chartTheme>} theme result of chartTheme
 * @param {function(number): string} formatTick label of a value on the y axis
 */
export function valueScales(theme, formatTick) {
	return {
		x: { grid: { display: false }, border: { color: theme.grid }, ticks: { color: theme.secondaryText } },
		y: { beginAtZero: true, grid: { color: theme.grid }, border: { display: false }, ticks: { color: theme.secondaryText, callback: formatTick } },
	}
}
