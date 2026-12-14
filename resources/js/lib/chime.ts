/**
 * A short two-note chime for a new order, made with Web Audio so there's no
 * sound file to load. Browsers only play it once the page has been
 * interacted with; a kitchen tablet that's been tapped once is fine.
 */
export function playChime(): void {
	try {
		const AudioContextClass =
			window.AudioContext ??
			(window as unknown as { webkitAudioContext?: typeof AudioContext })
				.webkitAudioContext

		if (!AudioContextClass) {
			return
		}

		const context = new AudioContextClass()

		;[880, 1320].forEach((frequency, index) => {
			const oscillator = context.createOscillator()
			const gain = context.createGain()
			const start = context.currentTime + index * 0.18

			oscillator.type = "sine"
			oscillator.frequency.value = frequency
			gain.gain.setValueAtTime(0.0001, start)
			gain.gain.exponentialRampToValueAtTime(0.3, start + 0.02)
			gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.3)
			oscillator.connect(gain).connect(context.destination)
			oscillator.start(start)
			oscillator.stop(start + 0.32)
		})

		window.setTimeout(() => context.close(), 1000)
	} catch {
		// No sound available: the toast still shows.
	}
}
