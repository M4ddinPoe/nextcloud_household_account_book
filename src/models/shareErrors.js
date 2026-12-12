import { t } from '@nextcloud/l10n'
import { APP_ID } from '../appId.js'
import { SHARE_ERROR_INVALID_PERCENT, SHARE_ERROR_NO_PARTICIPANTS } from './expenseDraft.js'

/**
 * @param {string} error error code of toSharesRequest
 * @return {string} message for the user
 */
export function shareErrorMessage(error) {
	if (error === SHARE_ERROR_NO_PARTICIPANTS) {
		return t(APP_ID, 'Please choose at least one member who shares the expense.')
	}
	if (error === SHARE_ERROR_INVALID_PERCENT) {
		return t(APP_ID, 'Please enter a percentage greater than zero for every participant, e.g. 33.33.')
	}
	return t(APP_ID, 'The percentages must add up to 100 percent.')
}
