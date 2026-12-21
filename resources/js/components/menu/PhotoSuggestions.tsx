import { Check, Sparkles } from "lucide-react"
import { Button } from "@/components/ui/button"
import { Spinner } from "@/components/ui/spinner"
import toast from "@/lib/toast"
import { errorMessage } from "@/queries/kitchens"
import {
	useSuggestPhotos,
	type PhotoSuggestionResults,
	type SuggestedPhoto,
} from "@/queries/menu-items"

type Props = {
	dish: {
		name: string
		category?: string | null
		subcategory?: string | null
		description?: string | null
	}
	/**
	 * The photos found so far. Held by the form, so removing a picked photo
	 * shows them again without searching a second time.
	 */
	results: PhotoSuggestionResults | null
	onResults: (results: PhotoSuggestionResults) => void
	/** Called with the photo the owner tapped; it's used when they save. */
	onPicked: (photo: SuggestedPhoto) => void
}

/**
 * A "Find with AI" button: the AI turns the dish into photo searches and
 * the owner taps the photo they want. Uploading their own stays the other
 * way to add one.
 */
export default function PhotoSuggestions({
	dish,
	results,
	onResults,
	onPicked,
}: Props) {
	const suggestPhotos = useSuggestPhotos()

	const find = () =>
		suggestPhotos.mutate(dish, {
			onSuccess: onResults,
			onError: (error) =>
				toast.error("Couldn't find photos", {
					description: errorMessage(error, "Upload your own instead."),
				}),
		})

	return (
		<div className="space-y-3">
			<Button
				type="button"
				size="sm"
				disabled={!dish.name.trim() || suggestPhotos.isPending}
				title={dish.name.trim() ? undefined : "Type the dish's name first"}
				onClick={find}>
				{suggestPhotos.isPending ? (
					<Spinner />
				) : (
					<Sparkles className="size-4" />
				)}
				{suggestPhotos.isPending ? "Finding photos..." : "Find with AI"}
			</Button>

			{results && (
				<div className="space-y-2">
					{results.photos.length ? (
						<>
							<p className="text-xs text-muted-foreground">
								Searched for {results.queries.join(", ")}. Tap the one you want.
							</p>
							<div className="grid grid-cols-3 gap-2">
								{results.photos.map((photo) => (
									<button
										key={photo.id}
										type="button"
										onClick={() => onPicked(photo)}
										title={`Photo by ${photo.photographer} on Unsplash`}
										className="group relative aspect-square overflow-hidden rounded-lg border focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none">
										<img
											src={photo.thumbnail}
											alt={`${dish.name}, by ${photo.photographer}`}
											loading="lazy"
											className="size-full object-cover transition-transform group-hover:scale-105"
										/>
										<span className="absolute inset-0 hidden items-center justify-center bg-black/40 text-white group-hover:flex">
											<Check className="size-6" />
										</span>
									</button>
								))}
							</div>
						</>
					) : (
						<p className="text-xs text-muted-foreground">
							No photos found for {results.queries.join(", ")}. Upload your own
							instead.
						</p>
					)}
				</div>
			)}
		</div>
	)
}
