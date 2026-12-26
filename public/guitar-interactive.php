<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="UTF-8" />
		<meta name="viewport" content="width=device-width, initial-scale=1" />
		<title>Interactive Guitar Fretboard with Piano Mapping</title>

		<style>
			/* Keep the page usable even if Tailwind is not loaded */
			body {
				font-family: system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif;
				margin: 16px;
			}
			.row {
				display: flex;
				gap: 20px;
				align-items: flex-start;
				flex-wrap: wrap;
			}
			#note-panel {
				font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono",
					"Courier New", monospace;
				line-height: 1.5;
				min-width: 220px;
				padding: 10px 12px;
				border: 1px solid #ddd;
				border-radius: 10px;
				background: #fafafa;
			}
			#note-panel .hint {
				color: #666;
				font-size: 12px;
				margin-bottom: 6px;
			}
			a {
				color: #0b57d0;
			}
		</style>
	</head>

	<body>
		<p>
			<a
				href="https://statecollegeguitarlessons.site/journal/entry/diatonic-modes-guitar-interactive-svg-web-components"
				target="_blank"
				rel="noopener noreferrer"
			>
				More about it
			</a>
		</p>

		<!-- CARD: AnnieDeBrowsa SAP Preview Tool  -->
		<!-- Styled with Tailwind CSS (latest, via CDN) -->
		<details
			id="adb-card-github"
			class="content-item card border rounded-lg mr-4 mb-4 p-2 hover:bg-gray-50 transition w-80"
		>
			<summary class="flex items-center gap-2 cursor-pointer text-lg font-semibold">
				<img
					src="https://github.githubassets.com/favicons/favicon.svg"
					alt="GitHub"
					class="w-6 h-6"
				/>
				SPA Preview Tool
			</summary>

			<div class="expanded-content flex flex-col items-start mt-2">
				<div class="mb-2">
					<a
						href="https://github.com/ajaxStardust/AnnieDeBrowsa.git"
						target="_blank"
						rel="noopener noreferrer"
						class="text-blue-600 hover:underline font-mono"
					>
						ajaxStardust / AnnieDeBrowsa
					</a>
				</div>

				<div class="flex flex-wrap gap-2 mb-2">
					<!-- Only meaningful badges -->
					<img
						src="https://img.shields.io/github/forks/ajaxStardust/AnnieDeBrowsa?style=flat-square"
						alt="Forks"
					/>
					<img
						src="https://img.shields.io/github/contributors/ajaxStardust/AnnieDeBrowsa?style=flat-square"
						alt="Contributors"
					/>
					<img
						src="https://img.shields.io/github/commit-activity/m/ajaxStardust/AnnieDeBrowsa?style=flat-square"
						alt="Commit Activity"
					/>
				</div>

				<div class="text-sm text-gray-700 font-mono">
					<p>
						Developer&apos;s easy
						<a
							class="text-blue-600 hover:underline"
							href="https://transform.dufospy.com"
							target="_blank"
							rel="noopener noreferrer"
							>PREVIEW</a
						>
						rendered SPA.
					</p>
					<p>
						Debug quickly with
						<a
							href="https://transform.dufospy.com"
							target="_blank"
							rel="noopener noreferrer"
							>Firebug-Lite</a
						>. PLUS: System Path to HTTP
						<a
							href="https://transform.dufospy.com/public/default.php"
							target="_blank"
							rel="noopener noreferrer"
							>URL Transformation</a
						>
						Tool!
					</p>
				</div>
			</div>
		</details>

		<hr class="cf clearfix hidden" />
		<!-- CARD END AnnieDeBrowsa SPA Preview Tool for Developers. -->

		<h2>Interactive Guitar Fretboard (with Piano Visualization)</h2>

		<div class="row">
			<guitar-fretboard frets="12" scale="G" difficulty="basic" colorintervals>
			</guitar-fretboard>

			<div id="note-panel" aria-live="polite">
				<div class="hint">Click a highlighted note to toggle it.</div>
				<div id="note-panel-content"></div>
			</div>
		</div>

		<p>
			<a href="/interactive.php" target="_blank" rel="noopener noreferrer">
				Current "working" iteration
			</a>
		</p>
		<p>
			<a
				href="/public/guitar-interactive-base.php"
				target="_blank"
				rel="noopener noreferrer"
			>
				Current Testing Iteration
			</a>
		</p>
		<p>
			<a href="https://transform.dufospy.com" target="_blank" rel="noopener noreferrer">
				Look under 🇮 here for other Iterations
			</a>
		</p>

		<script type="module">
			class GuitarFretboard extends HTMLElement {
				static get observedAttributes() {
					return ["frets"];
				}

				constructor() {
					super();
					this.attachShadow({ mode: "open" });

					this.strings = 6;
					this.frets = parseInt(this.getAttribute("frets"), 10) || 12;

					// Allowed/correct targets for the exercise (as in your original)
					this.highlighted = new Set([
						"6-3",
						"6-5",
						"5-2",
						"5-3",
						"5-5",
						"4-2",
						"4-4",
						"4-5",
						"3-2",
						"3-4",
						"3-5",
						"2-3",
						"2-5",
						"1-2",
						"1-3",
					]);

					this.ghost = new Set(["6-2"]);

					this.activePerString = new Map();
					this.wrongIndicators = new Map();

					for (let s = 1; s <= this.strings; s++) {
						this.activePerString.set(s, new Set());
						this.wrongIndicators.set(s, new Set());
					}

					this.tempFlashNotes = new Set();
					this.tempFlashPitches = new Set();

					// Your original sparse map (kept); we guard for undefined notes now.
					this.scaleMap = {
						6: { 0: "E", 2: "F#", 3: "G", 5: "A", 7: "B" },
						5: { 0: "A", 2: "B", 3: "C", 5: "D", 7: "E" },
						4: { 0: "D", 2: "E", 4: "F#", 5: "G", 7: "A" },
						3: { 0: "G", 2: "A", 4: "B", 5: "C", 7: "D" },
						2: { 0: "B", 3: "D", 5: "E", 7: "F#" },
						1: { 0: "E", 2: "F#", 3: "G", 5: "A", 7: "B" },
					};

					this.pianoKeys = [
						{ note: "C", type: "white" },
						{ note: "C#", type: "black" },
						{ note: "D", type: "white" },
						{ note: "D#", type: "black" },
						{ note: "E", type: "white" },
						{ note: "F", type: "white" },
						{ note: "F#", type: "black" },
						{ note: "G", type: "white" },
						{ note: "G#", type: "black" },
						{ note: "A", type: "white" },
						{ note: "A#", type: "black" },
						{ note: "B", type: "white" },
					];

					this.render();
					this.emitNoteChange(); // initialize panel listeners
				}

				attributeChangedCallback(name, oldValue, newValue) {
					if (name === "frets" && oldValue !== newValue) {
						const parsed = parseInt(newValue, 10);
						this.frets = Number.isFinite(parsed) ? parsed : 12;
						this.render();
						this.emitNoteChange();
					}
				}

				emitNoteChange() {
					// Serialize sets so the event payload is structured-cloneable.
					const active = {};
					for (let s = 1; s <= this.strings; s++) {
						active[s] = [...this.activePerString.get(s)].sort((a, b) => a - b);
					}

					this.dispatchEvent(
						new CustomEvent("notechange", {
							detail: {
								activePerString: active,
								scaleMap: this.scaleMap,
								strings: this.strings,
							},
							bubbles: true,
							composed: true,
						})
					);
				}

				render() {
					const width = 720;
					const fretboardHeight = 180;
					const pianoHeight = 140;
					const verticalGap = 24;

					const stringSpacing = fretboardHeight / (this.strings + 1);
					const fretSpacing = width / (this.frets + 1);

					// FIX: correct namespace
					const svgNS = "http://www.w3.org/2000/svg";

					this.shadowRoot.innerHTML = `
						<style>
							:host { display: inline-block; }
							/* Make clicking clearer */
							svg { user-select: none; -webkit-tap-highlight-color: transparent; }
						</style>
					`;

					/* === FRETBOARD SVG === */
					const fretboard = document.createElementNS(svgNS, "svg");
					fretboard.setAttribute("viewBox", `0 0 ${width} ${fretboardHeight}`);
					fretboard.setAttribute("width", width);
					fretboard.setAttribute("height", fretboardHeight);

					for (let s = 0; s < this.strings; s++) {
						const y = stringSpacing * (s + 1);
						const line = document.createElementNS(svgNS, "line");
						line.setAttribute("x1", 0);
						line.setAttribute("y1", y);
						line.setAttribute("x2", width);
						line.setAttribute("y2", y);
						line.setAttribute("stroke", "black");
						line.setAttribute("stroke-width", 2);
						fretboard.appendChild(line);
					}

					for (let f = 0; f <= this.frets; f++) {
						const x = fretSpacing * (f + 1);
						const line = document.createElementNS(svgNS, "line");
						line.setAttribute("x1", x);
						line.setAttribute("y1", stringSpacing);
						line.setAttribute("x2", x);
						line.setAttribute("y2", fretboardHeight - stringSpacing);
						line.setAttribute("stroke", f === 0 ? "black" : "#888");
						line.setAttribute("stroke-width", f === 0 ? 4 : 2);
						fretboard.appendChild(line);
					}

					for (let s = 0; s < this.strings; s++) {
						for (let f = 0; f <= this.frets; f++) {
							const key = `${s + 1}-${f}`;
							const cx = fretSpacing * (f + 0.5);
							const cy = stringSpacing * (s + 1);

							const circle = document.createElementNS(svgNS, "circle");
							circle.setAttribute("cx", cx);
							circle.setAttribute("cy", cy);
							circle.setAttribute("r", 8);
							circle.setAttribute("stroke", "black");
							circle.style.cursor = "pointer";

							const activeSet = this.activePerString.get(s + 1);
							const wrongSet = this.wrongIndicators.get(s + 1);

							if (this.tempFlashNotes.has(key)) {
								circle.setAttribute("fill", "orange");
							} else if (activeSet.has(f)) {
								circle.setAttribute("fill", "red");
							} else if (wrongSet.has(f)) {
								circle.setAttribute("fill", "grey");
							} else if (this.ghost.has(key)) {
								circle.setAttribute("fill", "rgba(0,0,0,0.25)");
							} else {
								circle.setAttribute("fill", "transparent");
							}

							circle.addEventListener("click", () => {
								if (!this.highlighted.has(key)) {
									wrongSet.add(f);
									this.render();
									setTimeout(() => {
										wrongSet.delete(f);
										this.render();
										this.emitNoteChange();
									}, 2500);
									return;
								}

								// FIX: guard undefined notes in the sparse scaleMap
								const note = this.scaleMap[s + 1]?.[f];
								if (!note) return;

								activeSet.has(f) ? activeSet.delete(f) : activeSet.add(f);

								this.flashMatchingNotes(note);
								this.render();
								this.emitNoteChange();
							});

							fretboard.appendChild(circle);
						}
					}

					this.shadowRoot.appendChild(fretboard);

					const spacer = document.createElement("div");
					spacer.style.height = verticalGap + "px";
					this.shadowRoot.appendChild(spacer);

					this.shadowRoot.appendChild(this.renderPiano(svgNS, width, pianoHeight));
				}

				renderPiano(svgNS, width, height) {
					const piano = document.createElementNS(svgNS, "svg");
					piano.setAttribute("viewBox", `0 0 ${width} ${height}`);
					piano.setAttribute("width", width);
					piano.setAttribute("height", height);

					const whiteKeyWidth = width / 7;
					let whiteIndex = 0;

					this.pianoKeys.forEach((k) => {
						if (k.type !== "white") return;

						const x = whiteIndex * whiteKeyWidth;

						const rect = document.createElementNS(svgNS, "rect");
						rect.setAttribute("x", x);
						rect.setAttribute("y", 0);
						rect.setAttribute("width", whiteKeyWidth);
						rect.setAttribute("height", height);
						rect.setAttribute("stroke", "black");
						rect.setAttribute("fill", this.tempFlashPitches.has(k.note) ? "orange" : "white");

						const label = document.createElementNS(svgNS, "text");
						label.setAttribute("x", x + whiteKeyWidth / 2);
						label.setAttribute("y", height - 12);
						label.setAttribute("text-anchor", "middle");
						label.setAttribute("font-size", "14");
						label.textContent = k.note;

						piano.appendChild(rect);
						piano.appendChild(label);

						whiteIndex++;
					});

					const blackKeyWidth = whiteKeyWidth * 0.6;
					const blackKeyHeight = height * 0.65;
					const blackOffsets = { "C#": 0.7, "D#": 1.7, "F#": 3.7, "G#": 4.7, "A#": 5.7 };

					this.pianoKeys.forEach((k) => {
						if (k.type !== "black") return;

						const x = blackOffsets[k.note] * whiteKeyWidth - blackKeyWidth / 2;

						const rect = document.createElementNS(svgNS, "rect");
						rect.setAttribute("x", x);
						rect.setAttribute("y", 0);
						rect.setAttribute("width", blackKeyWidth);
						rect.setAttribute("height", blackKeyHeight);
						rect.setAttribute("fill", this.tempFlashPitches.has(k.note) ? "orange" : "black");

						const label = document.createElementNS(svgNS, "text");
						label.setAttribute("x", x + blackKeyWidth / 2);
						label.setAttribute("y", blackKeyHeight - 8);
						label.setAttribute("text-anchor", "middle");
						label.setAttribute("font-size", "10");
						label.setAttribute("fill", "white");
						label.textContent = k.note;

						piano.appendChild(rect);
						piano.appendChild(label);
					});

					return piano;
				}

				flashMatchingNotes(note) {
					this.tempFlashNotes.clear();
					this.tempFlashPitches.clear();
					this.tempFlashPitches.add(note);

					for (let s = 1; s <= this.strings; s++) {
						for (let f = 0; f <= this.frets; f++) {
							if (this.scaleMap[s]?.[f] === note) {
								this.tempFlashNotes.add(`${s}-${f}`);
							}
						}
					}

					this.render();

					setTimeout(() => {
						this.tempFlashNotes.clear();
						this.tempFlashPitches.clear();
						this.render();
					}, 500);
				}
			}

			customElements.define("guitar-fretboard", GuitarFretboard);

			// Page-level listener updates the panel via events (so multiple components can coexist)
			window.addEventListener("notechange", (e) => {
				const { activePerString, scaleMap, strings } = e.detail || {};
				if (!activePerString || !scaleMap) return;

				const out = [];
				for (let s = strings; s >= 1; s--) {
					const frets = activePerString[s] || [];
					const notes = frets.map((f) => scaleMap[s]?.[f] || "-");
					out.push(`${s}  ${notes.join(", ")}`);
				}

				const target = document.getElementById("note-panel-content");
				if (target) {
					target.innerHTML = out.map((line) => `${line}`).join("<br>");
				}
			});
		</script>
	</body>
</html>