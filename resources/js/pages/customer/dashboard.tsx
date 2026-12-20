import { useState } from "react"
import { ChevronRight, MapPin, Store } from "lucide-react"
import { kes } from "@/components/kitchens/amounts"
import { useDebouncedValue } from "@/components/super/use-debounced-value"
import { Card, CardContent } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { opensAtText } from "@/lib/opening-hours"
import { Head } from "@/lib/spa"
import { cn } from "@/lib/utils"
import { usePublicKitchens } from "@/queries/public"

/** The customer portal's home: every kitchen, open ones first; tap one to see its menu and order. Open to guests. */
export default function CustomerDashboardPage() {
	const [searchQuery, setSearchQuery] = useState("")
	const search = useDebouncedValue(searchQuery)
	const { data: kitchens, isLoading } = usePublicKitchens(search)

	return (
		<>
			<Head title="Kitchens" />

			<div className="space-y-6">
				<div className="space-y-1">
					<h1 className="text-2xl font-bold">Kitchens</h1>
					<p className="text-sm text-muted-foreground">
						Pick a kitchen to see what's on today and order.
					</p>
				</div>

				{/* Search Start */}
				<Input
					type="search"
					label="Search (kitchen name or area)"
					value={searchQuery}
					onChange={(event) => setSearchQuery(event.target.value)}
				/>
				{/* Search End */}

				{isLoading ? (
					<div className="space-y-3">
						{Array.from({ length: 4 }).map((_, index) => (
							<Skeleton
								key={index}
								className="h-24 w-full rounded-xl"
							/>
						))}
					</div>
				) : !kitchens?.length ? (
					<Card>
						<CardContent className="py-10 text-center text-muted-foreground">
							{search
								? `No kitchen matches "${search}".`
								: "No kitchens yet. Check back soon."}
						</CardContent>
					</Card>
				) : (
					<div className="space-y-3">
						{kitchens.map((kitchen) => (
							<Link
								key={kitchen.id}
								href={`/customer/kitchens/${kitchen.id}`}
								variant="unstyled"
								className="block normal-case">
								<Card
									className={cn(
										"py-4 transition-colors hover:border-primary/50",
										!kitchen.isOpen && "opacity-70"
									)}>
									<CardContent className="flex items-center gap-4">
										<span className="flex size-14 shrink-0 items-center justify-center rounded-xl bg-secondary text-primary">
											<Store className="size-6" />
										</span>
										<div className="min-w-0 flex-1 space-y-1">
											<div className="flex flex-wrap items-center gap-2">
												<p className="font-semibold">{kitchen.name}</p>
												<span
													className={cn(
														"rounded-full px-2 py-0.5 text-xs font-medium",
														kitchen.isOpen
															? "bg-primary/10 text-primary"
															: "bg-muted text-muted-foreground"
													)}>
													{kitchen.isOpen
														? "Open"
														: (opensAtText(kitchen.opensAt) ?? "Closed")}
												</span>
											</div>
											<p className="flex items-center gap-1 truncate text-sm text-muted-foreground">
												<MapPin className="size-3.5 shrink-0" />
												{kitchen.location}
											</p>
											<p className="text-xs text-muted-foreground">
												{[
													`${kitchen.itemsCount} ${kitchen.itemsCount === 1 ? "dish" : "dishes"}`,
													kitchen.offersDelivery &&
														(kitchen.deliveryFee > 0
															? `Delivery ${kes(kitchen.deliveryFee)}`
															: "Free delivery"),
													kitchen.offersPickup && "Pickup",
												]
													.filter(Boolean)
													.join(" · ")}
											</p>
										</div>
										<ChevronRight className="size-5 shrink-0 text-muted-foreground" />
									</CardContent>
								</Card>
							</Link>
						))}
					</div>
				)}
			</div>
		</>
	)
}
