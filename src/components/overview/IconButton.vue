<template>
	<NcButton
		variant="tertiary"
		size="small"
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
})

const emit = defineEmits(['click'])
</script>
