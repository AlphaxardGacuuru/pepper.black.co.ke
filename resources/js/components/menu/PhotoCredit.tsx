import type { ImageCredit } from "@/queries/menu-items"

/** Where Unsplash links are tagged as coming from us (its API terms). */
const UNSPLASH_URL =
	"https://unsplash.com/?utm_source=black_pepper&utm_medium=referral"

/**
 * "Photo: Jane Doe / Unsplash", which Unsplash's API terms require next to
 * any photo picked from there. Nothing for the owner's own photos.
 */
export default function PhotoCredit({
	credit,
}: {
	credit: ImageCredit | null | undefined
}) {
	if (!credit) {
		return null
	}

	return (
		<p className="text-[11px] text-muted-foreground">
			Photo:{" "}
			<a
				href={credit.url}
				target="_blank"
				rel="noopener noreferrer"
				className="underline-offset-2 hover:underline">
				{credit.name}
			</a>{" "}
			/{" "}
			<a
				href={UNSPLASH_URL}
				target="_blank"
				rel="noopener noreferrer"
				className="underline-offset-2 hover:underline">
				Unsplash
			</a>
		</p>
	)
}
