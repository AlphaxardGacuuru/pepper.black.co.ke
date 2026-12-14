/** Digits (and one dot) only, as typed into an amount field. */
export function rawAmount(value: string): string {
	const cleaned = value.replace(/[^0-9.]/g, "")
	const [whole, ...decimals] = cleaned.split(".")

	return decimals.length > 0 ? `${whole}.${decimals.join("")}` : whole
}

/** "20000" as "20,000" for display in an amount field. */
export function formatAmount(raw: string | number | null | undefined): string {
	if (raw === null || raw === undefined || raw === "") {
		return ""
	}

	const [whole, decimals] = String(raw).split(".")
	const grouped = Number(whole || 0).toLocaleString("en-US")

	return decimals !== undefined ? `${grouped}.${decimals}` : grouped
}

/** "KES 20,000" from a number or an already formatted amount. */
export function kes(amount: string | number | null | undefined): string {
	if (amount === null || amount === undefined || amount === "") {
		return "KES 0"
	}

	return `KES ${typeof amount === "number" ? amount.toLocaleString("en-US") : amount}`
}
