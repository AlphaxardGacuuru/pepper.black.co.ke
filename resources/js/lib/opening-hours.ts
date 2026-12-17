/** The days a kitchen's hours are keyed by, Monday first. */
export const DAYS = ["mon", "tue", "wed", "thu", "fri", "sat", "sun"] as const

export type Day = (typeof DAYS)[number]

export const DAY_NAMES: Record<Day, string> = {
	mon: "Monday",
	tue: "Tuesday",
	wed: "Wednesday",
	thu: "Thursday",
	fri: "Friday",
	sat: "Saturday",
	sun: "Sunday",
}

/** A working day's hours; closing before opening runs past midnight. */
export type DayHours = { open: string; close: string }

/** Each day's hours, or null for a day off. */
export type OpeningHours = Record<Day, DayHours | null>

/** What a kitchen starts with when its owner turns hours on. */
export const DEFAULT_HOURS: OpeningHours = {
	mon: { open: "08:00", close: "20:00" },
	tue: { open: "08:00", close: "20:00" },
	wed: { open: "08:00", close: "20:00" },
	thu: { open: "08:00", close: "20:00" },
	fri: { open: "08:00", close: "20:00" },
	sat: { open: "08:00", close: "20:00" },
	sun: null,
}

/**
 * "Opens 08:00" today, "Opens tomorrow 08:00", else "Opens Tue 08:00",
 * from the server's next opening time.
 */
export function opensAtText(opensAt: string | null | undefined): string | null {
	if (!opensAt) {
		return null
	}

	const opening = new Date(opensAt)
	const time = opening.toLocaleTimeString("en-KE", {
		hour: "2-digit",
		minute: "2-digit",
		hour12: false,
		timeZone: "Africa/Nairobi",
	})
	const dayOf = (date: Date) =>
		date.toLocaleDateString("en-CA", { timeZone: "Africa/Nairobi" })
	const today = new Date()
	const tomorrow = new Date(today.getTime() + 24 * 60 * 60 * 1000)

	if (dayOf(opening) === dayOf(today)) {
		return `Opens ${time}`
	}

	if (dayOf(opening) === dayOf(tomorrow)) {
		return `Opens tomorrow ${time}`
	}

	return `Opens ${opening.toLocaleDateString("en-KE", { weekday: "short", timeZone: "Africa/Nairobi" })} ${time}`
}

/** "08:00 – 20:00", or "Closed" for a day off. */
export function hoursText(hours: DayHours | null | undefined): string {
	return hours ? `${hours.open} – ${hours.close}` : "Closed"
}
