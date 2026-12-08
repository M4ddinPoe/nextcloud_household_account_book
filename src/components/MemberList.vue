<template>
	<ul class="member-list">
		<li v-for="member in members" :key="member.key" class="member-list__item">
			<NcAvatar
				:user="member.userId ?? undefined"
				:displayName="member.displayName"
				:isNoUser="member.userId === null"
				:size="32" />
			<span class="member-list__name">{{ member.displayName }}</span>
			<span class="member-list__role">{{ roleLabel(member) }}</span>
			<IconButton
				v-if="removable && !member.isAdmin"
				:label="t(APP_ID, 'Remove')"
				@click="emit('remove', member.key)">
				<IconAccountRemove :size="20" />
			</IconButton>
		</li>
	</ul>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import NcAvatar from '@nextcloud/vue/components/NcAvatar'
import IconAccountRemove from 'vue-material-design-icons/AccountRemove.vue'
import IconButton from './IconButton.vue'
import { APP_ID } from '../appId.js'

defineProps({
	members: { type: Array, required: true },
	removable: { type: Boolean, default: false },
})

const emit = defineEmits(['remove'])

/**
 * @param {{isAdmin: boolean, userId: string|null}} member member to describe
 */
function roleLabel(member) {
	if (member.isAdmin) {
		return t(APP_ID, 'Admin')
	}
	return member.userId === null ? t(APP_ID, 'Custom member') : t(APP_ID, 'Member')
}
</script>

<style scoped lang="scss">
.member-list {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 2);

	&__item {
		display: flex;
		align-items: center;
		gap: calc(var(--default-grid-baseline) * 3);
	}

	&__name {
		flex: 1 1 auto;
	}

	&__role {
		color: var(--color-text-maxcontrast);
	}
}
</style>
