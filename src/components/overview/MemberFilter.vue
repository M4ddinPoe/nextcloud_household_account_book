<template>
	<NcSelect
		v-model="selectedOption"
		class="member-filter"
		:options="options"
		:clearable="false"
		:inputLabel="t(APP_ID, 'Show costs of')" />
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed } from 'vue'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import { APP_ID } from '../../appId.js'

const memberId = defineModel({ type: Number, default: null })

const props = defineProps({
	members: { type: Array, required: true },
})

const options = computed(() => [
	{ id: null, label: t(APP_ID, 'Everyone') },
	...props.members.map((member) => ({ id: member.id, label: member.displayName })),
])
const selectedOption = computed({
	get: () => options.value.find((option) => option.id === memberId.value) ?? options.value[0],
	set: (option) => {
		memberId.value = option.id
	},
})
</script>

<style scoped lang="scss">
.member-filter {
	max-width: 300px;
}
</style>
