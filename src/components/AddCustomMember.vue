<template>
	<div class="add-custom-member">
		<NcTextField
			v-model="name"
			:label="t(APP_ID, 'Name of a member without Nextcloud account')"
			:maxlength="255"
			@keydown.enter.prevent="add" />
		<IconButton :label="t(APP_ID, 'Add')" :disabled="!canAdd" @click="add">
			<IconAccountPlus :size="20" />
		</IconButton>
	</div>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed, ref } from 'vue'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import IconAccountPlus from 'vue-material-design-icons/AccountPlus.vue'
import IconButton from './IconButton.vue'
import { APP_ID } from '../appId.js'

const emit = defineEmits(['add'])

const name = ref('')
const canAdd = computed(() => name.value.trim() !== '')

/**
 * Adds the entered name as custom member and clears the input.
 */
function add() {
	if (canAdd.value) {
		emit('add', name.value.trim())
		name.value = ''
	}
}
</script>

<style scoped lang="scss">
.add-custom-member {
	display: flex;
	align-items: flex-end;
	gap: calc(var(--default-grid-baseline) * 2);
}
</style>
