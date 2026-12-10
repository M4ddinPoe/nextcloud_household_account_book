export const ZOOM_STEPS = [1, 1.5, 2, 3, 4]
export const FIT_ZOOM = ZOOM_STEPS[0]

/**
 * @param {number} zoom current zoom, 1 is the width of the view
 * @return {number} the next larger step, the largest step at most
 */
export function nextZoomStep(zoom) {
	return ZOOM_STEPS.find((step) => step > zoom) ?? ZOOM_STEPS.at(-1)
}

/**
 * @param {number} zoom current zoom, 1 is the width of the view
 * @return {number} the next smaller step, the smallest step at least
 */
export function previousZoomStep(zoom) {
	return ZOOM_STEPS.findLast((step) => step < zoom) ?? FIT_ZOOM
}
