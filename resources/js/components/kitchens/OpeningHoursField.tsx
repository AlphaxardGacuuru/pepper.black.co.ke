import { Copy } from "lucide-react"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Switch } from "@/components/ui/switch"
import {
	DAY_NAMES,
	DAYS,
	DEFAULT_HOURS,
	type Day,
	type DayHours,
	type OpeningHours,
} from "@/lib/opening-hours"
import type { FieldErrors } from "@/queries/kitchens"

type Props = {
	value: OpeningHours | null
	onChange: (value: OpeningHours | null) => void
	errors: FieldErrors
}

/**
 * Working days and hours. Off means no set hours, so "Taking orders"
 * alone decides; on, the kitchen only opens within each day's hours.
 */
export default function OpeningHoursField({ value, onChange, errors }: Props) {
	const setDay = (day: Day, hours: DayHours | null) =>
		value && onChange({ ...value, [day]: hours })

	const firstWorkingDay = value
		? DAYS.find((day) => value[day] !== null)
		: undefined

	return (
		<div className="space-y-4">
			<div className="flex items-center justify-between gap-4 rounded-lg border p-3">
				<div>
					<Label htmlFor="kitchen-has-hours">Working days and hours</Label>
					<p className="text-xs text-muted-foreground">
						{value
							? "Customers can only order within these hours, while Taking orders is on."
							: "Off: you're open whenever Taking orders is on."}
					</p>
				</div>
				{/* Has Hours Start */}
				<Switch
					id="kitchen-has-hours"
					checked={!!value}
					onCheckedChange={(on) => onChange(on ? DEFAULT_HOURS : null)}
				/>
				{/* Has Hours End */}
			</div>

			{value && (
				<div className="space-y-3">
					{DAYS.map((day) => {
						const hours = value[day]

						return (
							<div
								key={day}
								className="grid grid-cols-[7rem_auto] items-center gap-3 sm:grid-cols-[7rem_auto_1fr]">
								<div className="flex items-center gap-2">
									{/* Day Start */}
									<Switch
										id={`kitchen-day-${day}`}
										checked={!!hours}
										onCheckedChange={(on) =>
											setDay(day, on ? { open: "08:00", close: "20:00" } : null)
										}
									/>
									{/* Day End */}
									<Label htmlFor={`kitchen-day-${day}`}>{DAY_NAMES[day]}</Label>
								</div>
								{hours ? (
									<div className="col-span-2 grid grid-cols-2 gap-2 sm:col-span-1 sm:w-70">
										{/* Opens Start */}
										<Input
											type="time"
											label="Opens (e.g. 08:00)"
											className="pr-2"
											value={hours.open}
											onChange={(event) =>
												setDay(day, { ...hours, open: event.target.value })
											}
											error={errors[`openingHours.${day}.open`]}
										/>
										{/* Opens End */}
										{/* Closes Start */}
										<Input
											type="time"
											label="Closes (e.g. 20:00)"
											className="pr-2"
											value={hours.close}
											onChange={(event) =>
												setDay(day, { ...hours, close: event.target.value })
											}
											error={errors[`openingHours.${day}.close`]}
										/>
										{/* Closes End */}
									</div>
								) : (
									<p className="text-sm text-muted-foreground">Closed</p>
								)}
							</div>
						)
					})}
					<p className="text-xs text-muted-foreground">
						Closing earlier than opening (18:00 to 02:00) runs past midnight.
					</p>
					{firstWorkingDay && (
						<Button
							type="button"
							size="sm"
							onClick={() =>
								onChange(
									Object.fromEntries(
										DAYS.map((day) => [
											day,
											value[day] ? { ...value[firstWorkingDay]! } : null,
										])
									) as OpeningHours
								)
							}>
							<Copy className="size-4" />
							Use {DAY_NAMES[firstWorkingDay]}'s hours on every working day
						</Button>
					)}
				</div>
			)}
		</div>
	)
}
