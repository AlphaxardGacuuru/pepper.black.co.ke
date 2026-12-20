import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query"
import Axios from "@/lib/axios"

export type MyReferral = {
	id: string
	refereeId: string
	refereeName: string | null
	/** Whether they've set up a kitchen yet. */
	hasKitchen: boolean
	createdAt: string
}

export type MyReferralSummary = {
	link: string
	/** Whoever this user was credited to; null until someone is. */
	referredBy: { id: string; name: string } | null
	referrals: MyReferral[]
}

type SaveReferrerResponse = {
	status: boolean
	message: string
}

export const referralKeys = {
	all: ["referrals"] as const,
	mine: () => [...referralKeys.all, "mine"] as const,
}

export function useMyReferrals() {
	return useQuery({
		queryKey: referralKeys.mine(),
		queryFn: () =>
			Axios.get<{ data: MyReferralSummary }>("api/referrals/mine").then(
				(res) => res.data.data
			),
	})
}

/**
 * Credit the signed-in user to whoever referred them, by that person's
 * email. The API answers 200 with `status: false` when the email is
 * unknown, is the user's own, or they already have a referrer, so that
 * case is turned into an error carrying the server's message.
 */
export function useSaveReferrer() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: async (referer: string) => {
			const { data } = await Axios.post<SaveReferrerResponse>("api/referrals", {
				referer,
			})

			if (!data.status) {
				throw new Error(data.message)
			}

			return data
		},
		onSuccess: () => {
			void queryClient.invalidateQueries({ queryKey: referralKeys.all })
		},
	})
}

// ─── Referral capture ───────────────────────────────────────────────────────

// A shared "?ref=<userId>" link can land on any page; app.tsx stores the id
// here and the signup paths (register form, Google OAuth) read it back.
export const REFERRAL_STORAGE_KEY = "referralCode"

// User ids are UUIDs; anything else is ignored rather than sent on.
const REFERRAL_CODE_PATTERN = /^[A-Za-z0-9-]{1,64}$/

export function getStoredReferralCode(): string | null {
	try {
		const value = window.localStorage.getItem(REFERRAL_STORAGE_KEY)

		return value && REFERRAL_CODE_PATTERN.test(value) ? value : null
	} catch {
		return null
	}
}

export function storeReferralCode(value: string | null): void {
	if (!value || !REFERRAL_CODE_PATTERN.test(value)) {
		return
	}

	try {
		window.localStorage.setItem(REFERRAL_STORAGE_KEY, value)
	} catch {
		// Storage unavailable (private mode): the referral is simply lost.
	}
}

export function clearStoredReferralCode(): void {
	try {
		window.localStorage.removeItem(REFERRAL_STORAGE_KEY)
	} catch {
		// Nothing to clear.
	}
}

/** `/login/google/redirect`, carrying the stored referral when there is one. */
export function withReferral(url: string): string {
	const code = getStoredReferralCode()

	if (!code) {
		return url
	}

	return `${url}${url.includes("?") ? "&" : "?"}ref=${encodeURIComponent(code)}`
}
