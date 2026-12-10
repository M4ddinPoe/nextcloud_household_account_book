<template>
	<p class="receipt-reader-note">
		<component :is="isServer ? IconCloudCheckOutline : IconMonitor" :size="16" />
		<span>{{ description }}</span>
	</p>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed } from 'vue'
import IconCloudCheckOutline from 'vue-material-design-icons/CloudCheckOutline.vue'
import IconMonitor from 'vue-material-design-icons/Monitor.vue'
import { APP_ID } from '../../appId.js'
import { READER_BROWSER, READER_SERVER, SERVER_UNAVAILABLE } from '../../services/receiptRecognition.js'

const props = defineProps({
	reader: { type: Object, required: true },
})

const isServer = computed(() => props.reader.kind === READER_SERVER)

/**
 * @param {{kind: string, provider?: string|null, reason?: string}} reader who read the receipt and why
 * @return {string} which text recognition read the receipt
 */
function describeReader(reader) {
	if (reader.kind === READER_SERVER) {
		return reader.provider
			? t(APP_ID, 'Read by the AI of Nextcloud ({provider}).', { provider: reader.provider })
			: t(APP_ID, 'Read by the AI of Nextcloud.')
	}
	const isUnavailable = reader.reason === SERVER_UNAVAILABLE
	if (reader.kind === READER_BROWSER) {
		return isUnavailable
			? t(APP_ID, 'Read in the browser with tesseract.js, because no AI for reading receipts is set up in Nextcloud.')
			: t(APP_ID, 'Read in the browser with tesseract.js, because the AI of Nextcloud gave no usable result.')
	}
	return isUnavailable
		? t(APP_ID, 'The text recognition in the browser failed, and no AI for reading receipts is set up in Nextcloud.')
		: t(APP_ID, 'Neither the AI of Nextcloud nor the text recognition in the browser could read the receipt.')
}

const description = computed(() => describeReader(props.reader))
</script>

<style scoped lang="scss">
.receipt-reader-note {
	display: flex;
	align-items: center;
	gap: var(--default-grid-baseline);
	color: var(--color-text-maxcontrast);
}
</style>
