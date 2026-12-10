<template>
	<div class="receipt-reader-note">
		<p class="receipt-reader-note__text">
			<component :is="isServer ? IconCloudCheckOutline : IconMonitor" :size="16" />
			<span>{{ description }}</span>
		</p>
		<details v-if="reader.answer" class="receipt-reader-note__answer">
			<summary>{{ t(APP_ID, 'Show the answer of the AI') }}</summary>
			<pre>{{ reader.answer }}</pre>
		</details>
	</div>
</template>

<script setup>
import { n, t } from '@nextcloud/l10n'
import { computed } from 'vue'
import IconCloudCheckOutline from 'vue-material-design-icons/CloudCheckOutline.vue'
import IconMonitor from 'vue-material-design-icons/Monitor.vue'
import { APP_ID } from '../../appId.js'
import {
	READER_BROWSER,
	READER_SERVER,
	SERVER_TIMEOUT,
	SERVER_TIMEOUT_MS,
	SERVER_UNAVAILABLE,
	SERVER_UNUSABLE,
} from '../../services/receiptRecognition.js'

const props = defineProps({
	reader: { type: Object, required: true },
})

const isServer = computed(() => props.reader.kind === READER_SERVER)

const BROWSER_DESCRIPTIONS = {
	[SERVER_UNAVAILABLE]: () => t(APP_ID, 'Read in the browser with tesseract.js, because no AI for reading receipts is set up in Nextcloud.'),
	[SERVER_TIMEOUT]: () => n(
		APP_ID,
		'Read in the browser with tesseract.js, because the AI of Nextcloud did not answer within %n minute.',
		'Read in the browser with tesseract.js, because the AI of Nextcloud did not answer within %n minutes.',
		SERVER_TIMEOUT_MS / 60000,
	),
	[SERVER_UNUSABLE]: () => t(APP_ID, 'Read in the browser with tesseract.js, because the answer of the AI of Nextcloud contained neither date nor amount.'),
}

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
	if (reader.kind === READER_BROWSER) {
		return BROWSER_DESCRIPTIONS[reader.reason]?.() ?? t(APP_ID, 'Read in the browser with tesseract.js, because the AI of Nextcloud reported an error.')
	}
	return reader.reason === SERVER_UNAVAILABLE
		? t(APP_ID, 'The text recognition in the browser failed, and no AI for reading receipts is set up in Nextcloud.')
		: t(APP_ID, 'Neither the AI of Nextcloud nor the text recognition in the browser could read the receipt.')
}

const description = computed(() => describeReader(props.reader))
</script>

<style scoped lang="scss">
.receipt-reader-note {
	color: var(--color-text-maxcontrast);

	&__text {
		display: flex;
		align-items: center;
		gap: var(--default-grid-baseline);
	}

	&__answer pre {
		max-height: 12em;
		overflow: auto;
		white-space: pre-wrap;
		padding: var(--default-grid-baseline);
		background-color: var(--color-background-dark);
		border-radius: var(--border-radius);
	}
}
</style>
