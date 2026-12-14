/** Mirrors Service::normalizePhoneNumber() on the backend: 07.. / 01..
 *  numbers become 2547.. / 2541.., anything else keeps its digits. */
export function normalizePhoneNumber(phone: string): string {
	const digits = phone.replace(/\D/g, "")

	if (digits.startsWith("0") && digits.length === 10) {
		return `254${digits.slice(1)}`
	}

	return digits
}

/** Same rule as the send-money endpoint: 0XXXXXXXXX, 254XXXXXXXXX or
 *  +254XXXXXXXXX (spaces and dashes are ignored here and stripped by
 *  toMpesaPhone before sending). */
export function isValidKenyanPhone(phone: string): boolean {
	return /^(\+?254|0)\d{9}$/.test(phone.replace(/[\s-]/g, ""))
}

/** The number as the send-money endpoint accepts it (no spaces/dashes). */
export function toMpesaPhone(phone: string): string {
	return phone.replace(/[\s-]/g, "")
}
