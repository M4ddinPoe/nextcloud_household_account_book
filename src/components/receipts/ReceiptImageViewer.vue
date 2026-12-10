<template>
	<div class="receipt-image-viewer">
		<div class="receipt-image-viewer__toolbar">
			<IconButton :label="t(APP_ID, 'Zoom out')" :disabled="zoom === FIT_ZOOM" @click="changeZoom(previousZoomStep(zoom))">
				<IconMagnifyMinusOutline :size="20" />
			</IconButton>
			<span class="receipt-image-viewer__percent">{{ zoomText }}</span>
			<IconButton :label="t(APP_ID, 'Zoom in')" :disabled="zoom === MAXIMUM_ZOOM" @click="changeZoom(nextZoomStep(zoom))">
				<IconMagnifyPlusOutline :size="20" />
			</IconButton>
			<IconButton :label="t(APP_ID, 'Fit to width')" :disabled="zoom === FIT_ZOOM" @click="changeZoom(FIT_ZOOM)">
				<IconFitToPageOutline :size="20" />
			</IconButton>
		</div>
		<div
			ref="viewport"
			class="receipt-image-viewer__viewport"
			:class="{ 'receipt-image-viewer__viewport--zoomed': zoom > FIT_ZOOM }"
			@pointerdown="startPanning"
			@pointermove="pan"
			@pointerup="stopPanning"
			@pointercancel="stopPanning">
			<img
				class="receipt-image-viewer__image"
				:src="src"
				:alt="t(APP_ID, 'Receipt')"
				:style="{ width: `${zoom * 100}%` }"
				draggable="false"
				@dblclick="changeZoom(nextZoomStep(zoom))">
		</div>
	</div>
</template>

<script setup>
import { getCanonicalLocale, t } from '@nextcloud/l10n'
import { computed, nextTick, ref, useTemplateRef } from 'vue'
import IconFitToPageOutline from 'vue-material-design-icons/FitToPageOutline.vue'
import IconMagnifyMinusOutline from 'vue-material-design-icons/MagnifyMinusOutline.vue'
import IconMagnifyPlusOutline from 'vue-material-design-icons/MagnifyPlusOutline.vue'
import IconButton from '../IconButton.vue'
import { APP_ID } from '../../appId.js'
import { FIT_ZOOM, nextZoomStep, previousZoomStep, ZOOM_STEPS } from '../../models/zoomSteps.js'

defineProps({
	src: { type: String, required: true },
})

const MAXIMUM_ZOOM = ZOOM_STEPS.at(-1)

const zoom = ref(FIT_ZOOM)
const viewport = useTemplateRef('viewport')
let panStart = null

const zoomText = computed(() => new Intl.NumberFormat(getCanonicalLocale(), { style: 'percent' }).format(zoom.value))

/**
 * Zooms and keeps the point in the middle of the view in the middle.
 *
 * @param {number} newZoom zoom to show
 */
async function changeZoom(newZoom) {
	const view = viewport.value
	const centerX = (view.scrollLeft + view.clientWidth / 2) / view.scrollWidth
	const centerY = (view.scrollTop + view.clientHeight / 2) / view.scrollHeight
	zoom.value = newZoom
	await nextTick()
	view.scrollLeft = centerX * view.scrollWidth - view.clientWidth / 2
	view.scrollTop = centerY * view.scrollHeight - view.clientHeight / 2
}

/**
 * @param {PointerEvent} event press of the mouse button or finger; only the mouse pans, touch scrolls natively
 */
function startPanning(event) {
	if (event.pointerType !== 'mouse' || zoom.value === FIT_ZOOM) {
		return
	}
	panStart = { x: event.clientX, y: event.clientY, left: viewport.value.scrollLeft, top: viewport.value.scrollTop }
	viewport.value.setPointerCapture(event.pointerId)
}

/**
 * @param {PointerEvent} event movement while the mouse button is pressed
 */
function pan(event) {
	if (panStart) {
		viewport.value.scrollLeft = panStart.left - (event.clientX - panStart.x)
		viewport.value.scrollTop = panStart.top - (event.clientY - panStart.y)
	}
}

/**
 * Ends panning when the mouse button is released.
 */
function stopPanning() {
	panStart = null
}
</script>

<style scoped lang="scss">
.receipt-image-viewer {
	display: flex;
	flex-direction: column;
	gap: var(--default-grid-baseline);

	&__toolbar {
		display: flex;
		align-items: center;
		gap: var(--default-grid-baseline);
	}

	&__percent {
		min-width: 4em;
		text-align: center;
		font-variant-numeric: tabular-nums;
	}

	&__viewport {
		max-height: 70vh;
		overflow: auto;
		border: 1px solid var(--color-border);
		border-radius: var(--border-radius-large);

		&--zoomed {
			cursor: grab;

			&:active {
				cursor: grabbing;
			}
		}
	}

	&__image {
		display: block;
		max-width: none;
		user-select: none;
	}
}
</style>
