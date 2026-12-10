import { describe, expect, it } from 'vitest'
import { FIT_ZOOM, nextZoomStep, previousZoomStep, ZOOM_STEPS } from './zoomSteps.js'

describe('zoom steps', () => {
	it('goes to the next larger and smaller step', () => {
		expect(nextZoomStep(1)).toBe(1.5)
		expect(nextZoomStep(1.7)).toBe(2)
		expect(previousZoomStep(3)).toBe(2)
		expect(previousZoomStep(1.7)).toBe(1.5)
	})

	it('stays within the smallest and largest step', () => {
		expect(nextZoomStep(ZOOM_STEPS.at(-1))).toBe(ZOOM_STEPS.at(-1))
		expect(previousZoomStep(FIT_ZOOM)).toBe(FIT_ZOOM)
	})
})
