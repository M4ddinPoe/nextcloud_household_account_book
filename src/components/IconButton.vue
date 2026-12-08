<template>
	<NcButton
		:type="type"
		:variant="variant"
		size="small"
		:disabled="disabled"
		:aria-label="label"
		:title="label"
		@click="emit('click')">
		<template #icon>
			<slot />
		</template>
	</NcButton>
</template>

<script setup>
import NcButton from '@nextcloud/vue/components/NcButton'

defineProps({
	label: { type: String, required: true },
	type: { type: String, default: 'button' },
	variant: { type: String, default: 'tertiary' },
	disabled: { type: Boolean, default: false },
})

const emit = defineEmits(['click'])
</script>
