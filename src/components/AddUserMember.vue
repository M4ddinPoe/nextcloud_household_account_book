<template>
	<NcSelectUsers
		v-model="selectedUser"
		:options="options"
		:loading="isSearching"
		:inputLabel="t(APP_ID, 'Add Nextcloud user')"
		@search="search" />
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { ref, watch } from 'vue'
import NcSelectUsers from '@nextcloud/vue/components/NcSelectUsers'
import { APP_ID } from '../appId.js'
import { searchUsers } from '../services/userSearchApi.js'

const props = defineProps({
	excludedUserIds: { type: Array, default: () => [] },
})

const emit = defineEmits(['add'])

const selectedUser = ref(null)
const options = ref([])
const isSearching = ref(false)

watch(selectedUser, (user) => {
	if (user) {
		emit('add', { userId: user.id, displayName: user.displayName })
		selectedUser.value = null
		options.value = []
	}
})

/**
 * @param {string} searchTerm text typed into the user search
 */
async function search(searchTerm) {
	if (searchTerm.trim() === '') {
		options.value = []
		return
	}
	isSearching.value = true
	try {
		const users = await searchUsers(searchTerm)
		options.value = users.filter((user) => !props.excludedUserIds.includes(user.id))
	} finally {
		isSearching.value = false
	}
}
</script>
