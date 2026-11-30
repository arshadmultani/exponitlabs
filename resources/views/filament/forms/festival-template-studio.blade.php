@php
    $record = $getRecord();
    $initialImageUrl = $record ? $record->image_url : asset('images/festival-templates/dhanteras_clean.png');
    $initialY = $record ? (float) $record->text_y_percent : 56.84;
    $initialX = $record ? (float) $record->text_x_percent : 50.00;
    $initialAlign = $record ? $record->text_align : 'center';
    $initialColor = $record ? $record->text_color : '#3a1042';
    $initialFont = $record ? $record->font_family : 'PlayfairDisplay';
    $initialFontSize = $record ? (float) $record->font_size_percent : 3.60;
    $initialMaxWidth = $record ? (float) $record->max_width_percent : 53.00;
@endphp

<div x-data="festivalTemplateStudio({
    initialImageUrl: '{{ $initialImageUrl }}',
    initialY: {{ $initialY }},
    initialX: {{ $initialX }},
    initialAlign: '{{ $initialAlign }}',
    initialColor: '{{ $initialColor }}',
    initialFont: '{{ $initialFont }}',
    initialFontSize: {{ $initialFontSize }},
    initialMaxWidth: {{ $initialMaxWidth }},
    fontUrl: '/fonts/PlayfairDisplay.ttf'
})" 
@window:mouseup="isDragging = false"
class="space-y-6">

    {{-- TOP: Large Live Placement Preview Canvas covering the right half fully --}}
    <div class="bg-gray-50 dark:bg-gray-950 rounded-2xl p-4 border border-gray-200 dark:border-gray-800 flex flex-col items-center shadow-xs">
        
        {{-- Preview Header & Actions --}}
        <div class="w-full flex flex-wrap items-center justify-between pb-3 border-b border-gray-200 dark:border-gray-800 mb-3 text-xs gap-2">
            <span class="font-bold text-gray-900 dark:text-white flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <span class="text-sm font-semibold">Real-Time Placement Preview</span>
                <span class="text-[11px] text-gray-400 font-normal hidden sm:inline">(Click or drag poster to place)</span>
            </span>

            <div class="flex items-center gap-3">
                <label class="inline-flex items-center gap-1.5 cursor-pointer text-xs font-semibold text-gray-700 dark:text-gray-300 select-none">
                    <input type="checkbox" x-model="showGuides" @change="render()" class="rounded border-gray-300 text-purple-600 focus:ring-purple-500">
                    <span>Show Guidelines</span>
                </label>

                <button type="button" @click="downloadSampleCard()" class="text-purple-600 dark:text-purple-400 hover:text-purple-700 dark:hover:text-purple-300 font-bold text-xs flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span>Download PNG</span>
                </button>
            </div>
        </div>

        {{-- The Big Canvas: Covers the right column fully --}}
        <div class="relative w-full rounded-xl overflow-hidden shadow-md border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 flex items-center justify-center p-2">
            <canvas 
                x-ref="canvas" 
                @mousedown="onCanvasMouseDown($event)"
                @mousemove="onCanvasMouseMove($event)"
                @mouseup="onCanvasMouseUp()"
                @mouseleave="onCanvasMouseUp()"
                @touchstart.passive="onCanvasMouseDown($event.touches[0])"
                @touchmove.passive="onCanvasMouseMove($event.touches[0])"
                @touchend.passive="onCanvasMouseUp()"
                class="w-full h-auto max-h-[640px] object-contain rounded-lg shadow-xs block mx-auto cursor-crosshair select-none"
            ></canvas>

            {{-- Loading spinner --}}
            <div x-show="isRendering" class="absolute inset-0 bg-white/70 dark:bg-gray-900/70 backdrop-blur-xs flex items-center justify-center">
                <div class="animate-spin rounded-full h-10 w-10 border-b-2 border-purple-600"></div>
            </div>
        </div>

        {{-- HUD Coordinates Bar directly under the canvas --}}
        <div class="w-full mt-3 pt-2.5 border-t border-gray-200 dark:border-gray-800 flex flex-wrap items-center justify-between text-xs text-gray-600 dark:text-gray-400 font-mono gap-2">
            <div class="flex items-center gap-3 flex-wrap">
                <span>Vertical (Y): <strong class="text-purple-600 dark:text-purple-400 font-bold" x-text="yPercent.toFixed(1) + '%'"></strong></span>
                <span>Horizontal (X): <strong class="text-purple-600 dark:text-purple-400 font-bold" x-text="xPercent.toFixed(1) + '%'"></strong></span>
                <span>Size: <strong class="text-purple-600 dark:text-purple-400 font-bold" x-text="fontSizePercent.toFixed(1) + '%'"></strong></span>
                <span>Safe Max: <strong class="text-purple-600 dark:text-purple-400 font-bold" x-text="maxWidthPercent + '%'"></strong></span>
            </div>
            <div class="text-[11px] text-gray-400 font-sans">
                💡 Displays ONLY doctor's name with prefix 'Dr.' and NO specialty.
            </div>
        </div>
    </div>

    {{-- BOTTOM: Placement Sliders & Styling Controls --}}
    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 shadow-xs space-y-5">
        <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3">
            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-900 dark:text-white flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-purple-600"></span>
                <span>Placement Sliders & Style Controls</span>
            </h3>
            <span class="text-xs text-gray-400">Drag sliders or use -0.2% / +0.2% buttons for precision</span>
        </div>

        {{-- Row 1: The Primary Position Sliders (Y and X) --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            {{-- Vertical Height (Y) --}}
            <div class="space-y-1.5 p-3 rounded-xl bg-gray-50 dark:bg-gray-950 border border-gray-100 dark:border-gray-800">
                <div class="flex items-center justify-between text-xs">
                    <label class="font-bold text-gray-800 dark:text-gray-200">Vertical Height (Y Position)</label>
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="nudgeY(-0.2)" class="px-2 py-0.5 rounded bg-white dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 border text-[11px] font-mono font-bold shadow-2xs">-0.2%</button>
                        <span class="font-mono font-bold text-purple-600 dark:text-purple-400 text-xs px-2 py-0.5 rounded bg-purple-100/60 dark:bg-purple-950" x-text="yPercent.toFixed(2) + '%'"></span>
                        <button type="button" @click="nudgeY(0.2)" class="px-2 py-0.5 rounded bg-white dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 border text-[11px] font-mono font-bold shadow-2xs">+0.2%</button>
                    </div>
                </div>
                <input type="range" min="5" max="95" step="0.1" x-model.number="yPercent" @input="onControlsChanged()"
                       class="w-full accent-purple-600 cursor-pointer h-2.5 bg-gray-200 dark:bg-gray-700 rounded-lg mt-1" />
                <div class="flex justify-between text-[10px] text-gray-400 font-mono pt-0.5">
                    <span>5% (Top)</span>
                    <span>50% (Center)</span>
                    <span>95% (Bottom)</span>
                </div>
            </div>

            {{-- Horizontal Offset (X) --}}
            <div class="space-y-1.5 p-3 rounded-xl bg-gray-50 dark:bg-gray-950 border border-gray-100 dark:border-gray-800">
                <div class="flex items-center justify-between text-xs">
                    <label class="font-bold text-gray-800 dark:text-gray-200">Horizontal Offset (X Position)</label>
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="nudgeX(-0.2)" class="px-2 py-0.5 rounded bg-white dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 border text-[11px] font-mono font-bold shadow-2xs">-0.2%</button>
                        <span class="font-mono font-bold text-purple-600 dark:text-purple-400 text-xs px-2 py-0.5 rounded bg-purple-100/60 dark:bg-purple-950" x-text="xPercent.toFixed(2) + '%'"></span>
                        <button type="button" @click="nudgeX(0.2)" class="px-2 py-0.5 rounded bg-white dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 border text-[11px] font-mono font-bold shadow-2xs">+0.2%</button>
                    </div>
                </div>
                <input type="range" min="10" max="90" step="0.1" x-model.number="xPercent" @input="onControlsChanged()"
                       class="w-full accent-purple-600 cursor-pointer h-2.5 bg-gray-200 dark:bg-gray-700 rounded-lg mt-1" />
                <div class="flex justify-between text-[10px] text-gray-400 font-mono pt-0.5">
                    <span>10% (Left)</span>
                    <span>50% (Centered)</span>
                    <span>90% (Right)</span>
                </div>
            </div>
        </div>

        {{-- Row 2: Font Size & Safe Width --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="space-y-1.5 p-3 rounded-xl bg-gray-50 dark:bg-gray-950 border border-gray-100 dark:border-gray-800">
                <div class="flex items-center justify-between text-xs">
                    <label class="font-bold text-gray-800 dark:text-gray-200">Font Size Ratio</label>
                    <span class="font-mono text-xs font-bold text-purple-600" x-text="fontSizePercent.toFixed(1) + '%'"></span>
                </div>
                <input type="range" min="1.5" max="6.5" step="0.1" x-model.number="fontSizePercent" @input="onControlsChanged()"
                       class="w-full accent-purple-600 cursor-pointer h-2 bg-gray-200 dark:bg-gray-700 rounded-lg" />
            </div>

            <div class="space-y-1.5 p-3 rounded-xl bg-gray-50 dark:bg-gray-950 border border-gray-100 dark:border-gray-800">
                <div class="flex items-center justify-between text-xs">
                    <label class="font-bold text-gray-800 dark:text-gray-200">Safe Max Text Width</label>
                    <span class="font-mono text-xs font-bold text-purple-600" x-text="maxWidthPercent + '%'"></span>
                </div>
                <input type="range" min="20" max="90" step="1" x-model.number="maxWidthPercent" @input="onControlsChanged()"
                       class="w-full accent-purple-600 cursor-pointer h-2 bg-gray-200 dark:bg-gray-700 rounded-lg" />
            </div>
        </div>

        {{-- Row 3: Styling (Alignment, Colors, Font) --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-1">
            {{-- Alignment --}}
            <div class="space-y-1.5">
                <label class="text-xs font-bold text-gray-700 dark:text-gray-300">Text Alignment</label>
                <div class="grid grid-cols-3 gap-1.5">
                    <button type="button" @click="setAlignment('left')"
                            :class="textAlign === 'left' ? 'bg-purple-600 text-white font-bold' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300'"
                            class="py-2 px-2 rounded-lg text-xs text-center border border-gray-200 dark:border-gray-700 transition-colors">
                        Left
                    </button>
                    <button type="button" @click="setAlignment('center')"
                            :class="textAlign === 'center' ? 'bg-purple-600 text-white font-bold' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300'"
                            class="py-2 px-2 rounded-lg text-xs text-center border border-gray-200 dark:border-gray-700 transition-colors">
                        Center
                    </button>
                    <button type="button" @click="setAlignment('right')"
                            :class="textAlign === 'right' ? 'bg-purple-600 text-white font-bold' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300'"
                            class="py-2 px-2 rounded-lg text-xs text-center border border-gray-200 dark:border-gray-700 transition-colors">
                        Right
                    </button>
                </div>
            </div>

            {{-- Color Picker & Presets --}}
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-xs">
                    <label class="font-bold text-gray-700 dark:text-gray-300">Text Color</label>
                    <span class="font-mono text-xs font-bold uppercase" x-text="textColor"></span>
                </div>
                <div class="flex items-center gap-2">
                    <input type="color" x-model="textColor" @input="onControlsChanged()"
                           class="w-9 h-9 p-0.5 rounded-lg border border-gray-300 dark:border-gray-700 cursor-pointer bg-white" />
                    <div class="flex items-center gap-1">
                        <button type="button" @click="setColor('#3a1042')" title="Royal Plum"
                                class="w-6 h-6 rounded-full border border-gray-300 shadow-2xs shrink-0" style="background-color: #3a1042;"></button>
                        <button type="button" @click="setColor('#ffffff')" title="Pure White"
                                class="w-6 h-6 rounded-full border border-gray-300 shadow-2xs shrink-0" style="background-color: #ffffff;"></button>
                        <button type="button" @click="setColor('#f59e0b')" title="Festive Gold"
                                class="w-6 h-6 rounded-full border border-gray-300 shadow-2xs shrink-0" style="background-color: #f59e0b;"></button>
                        <button type="button" @click="setColor('#0a192f')" title="Deep Navy"
                                class="w-6 h-6 rounded-full border border-gray-300 shadow-2xs shrink-0" style="background-color: #0a192f;"></button>
                        <button type="button" @click="setColor('#064e3b')" title="Emerald Green"
                                class="w-6 h-6 rounded-full border border-gray-300 shadow-2xs shrink-0" style="background-color: #064e3b;"></button>
                        <button type="button" @click="setColor('#991b1b')" title="Crimson Red"
                                class="w-6 h-6 rounded-full border border-gray-300 shadow-2xs shrink-0" style="background-color: #991b1b;"></button>
                    </div>
                </div>
            </div>

            {{-- Font Family --}}
            <div class="space-y-1.5">
                <label class="text-xs font-bold text-gray-700 dark:text-gray-300">Font Family</label>
                <select x-model="fontFamily" @change="onControlsChanged()"
                        class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white py-2">
                    <option value="PlayfairDisplay">Playfair Display (Festive Serif)</option>
                    <option value="Inter">Inter (Modern Clean Sans)</option>
                </select>
            </div>
        </div>

        {{-- Row 4: Test Doctor Names Preview --}}
        <div class="space-y-2 border-t border-gray-100 dark:border-gray-800 pt-3">
            <label class="text-xs font-bold text-gray-700 dark:text-gray-300">Test Doctor Name Preview</label>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="setTestName('Dr. Amit Deshmukh')"
                        class="px-2.5 py-1 rounded-lg bg-gray-100 dark:bg-gray-800 hover:bg-purple-100 dark:hover:bg-purple-950 text-xs font-medium">
                    Dr. Amit Deshmukh (Normal)
                </button>
                <button type="button" @click="setTestName('Dr. R. Roy')"
                        class="px-2.5 py-1 rounded-lg bg-gray-100 dark:bg-gray-800 hover:bg-purple-100 dark:hover:bg-purple-950 text-xs font-medium">
                    Dr. R. Roy (Short)
                </button>
                <button type="button" @click="setTestName('Dr. Chandrashekhar Venkataraman')"
                        class="px-2.5 py-1 rounded-lg bg-gray-100 dark:bg-gray-800 hover:bg-purple-100 dark:hover:bg-purple-950 text-xs font-medium">
                    Dr. Chandrashekhar V. (Very Long)
                </button>
            </div>
            <input type="text" x-model="testDoctorName" @input="render()" placeholder="Type custom doctor name..."
                   class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white mt-1" />
        </div>
    </div>

</div>

{{-- Studio Alpine.js Engine --}}
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('festivalTemplateStudio', (config) => ({
            imageUrl: config.initialImageUrl,
            yPercent: config.initialY,
            xPercent: config.initialX,
            textAlign: config.initialAlign,
            textColor: config.initialColor,
            fontFamily: config.initialFont,
            fontSizePercent: config.initialFontSize,
            maxWidthPercent: config.initialMaxWidth,
            fontUrl: config.fontUrl,

            testDoctorName: 'Dr. Amit Deshmukh',
            showGuides: true,
            isRendering: false,
            bgImage: null,
            isDragging: false,

            async init() {
                await this.loadFont();
                await this.loadImage(this.imageUrl);
                this.render();

                // Listen for newly uploaded image in the Filament FileUpload above
                this.$watch('$wire.data.image_path', async (newVal) => {
                    if (newVal) {
                        let path = Array.isArray(newVal) ? Object.values(newVal)[0] : newVal;
                        if (typeof path === 'string') {
                            let url = path.startsWith('http') ? path : (path.startsWith('images/') ? '/' + path : '/storage/' + path);
                            await this.loadImage(url);
                            this.render();
                        }
                    }
                });
            },

            async loadFont() {
                try {
                    const font = new FontFace('PlayfairDisplay', `url(${this.fontUrl})`);
                    await font.load();
                    document.fonts.add(font);
                } catch (e) {
                    // fallback
                }
            },

            async loadImage(url) {
                if (!url) return;
                this.isRendering = true;
                const img = new Image();
                img.crossOrigin = 'anonymous';
                img.src = url;
                await new Promise((resolve) => {
                    img.onload = resolve;
                    img.onerror = resolve;
                });
                this.bgImage = img;
                this.isRendering = false;
            },

            onControlsChanged() {
                // Sync back to hidden Filament form state
                this.$wire.set('data.text_y_percent', parseFloat(this.yPercent.toFixed(2)), false);
                this.$wire.set('data.text_x_percent', parseFloat(this.xPercent.toFixed(2)), false);
                this.$wire.set('data.text_align', this.textAlign, false);
                this.$wire.set('data.text_color', this.textColor, false);
                this.$wire.set('data.font_family', this.fontFamily, false);
                this.$wire.set('data.font_size_percent', parseFloat(this.fontSizePercent.toFixed(2)), false);
                this.$wire.set('data.max_width_percent', parseFloat(this.maxWidthPercent.toFixed(2)), false);

                this.render();
            },

            onCanvasMouseDown(e) {
                this.isDragging = true;
                this.updatePositionFromMouse(e);
            },

            onCanvasMouseMove(e) {
                if (!this.isDragging) return;
                this.updatePositionFromMouse(e);
            },

            onCanvasMouseUp() {
                this.isDragging = false;
            },

            updatePositionFromMouse(e) {
                const canvas = this.$refs.canvas;
                if (!canvas) return;
                const rect = canvas.getBoundingClientRect();
                const clickX = e.clientX - rect.left;
                const clickY = e.clientY - rect.top;

                const xPct = Math.min(95, Math.max(5, parseFloat(((clickX / rect.width) * 100).toFixed(2))));
                const yPct = Math.min(95, Math.max(5, parseFloat(((clickY / rect.height) * 100).toFixed(2))));

                this.xPercent = xPct;
                this.yPercent = yPct;
                this.onControlsChanged();
            },

            nudgeY(delta) {
                this.yPercent = Math.min(95, Math.max(5, parseFloat((this.yPercent + delta).toFixed(2))));
                this.onControlsChanged();
            },

            nudgeX(delta) {
                this.xPercent = Math.min(90, Math.max(10, parseFloat((this.xPercent + delta).toFixed(2))));
                this.onControlsChanged();
            },

            setAlignment(align) {
                this.textAlign = align;
                this.onControlsChanged();
            },

            setColor(hex) {
                this.textColor = hex;
                this.onControlsChanged();
            },

            setTestName(name) {
                this.testDoctorName = name;
                this.render();
            },

            formatDoctorName(raw) {
                let name = (raw || 'Doctor').trim();
                while (/^dr\.?\s*/i.test(name)) {
                    name = name.replace(/^dr\.?\s*/i, '');
                }
                return 'Dr. ' + (name || 'Doctor');
            },

            render() {
                const canvas = this.$refs.canvas;
                if (!canvas) return;

                const ctx = canvas.getContext('2d');
                const W = (this.bgImage && this.bgImage.naturalWidth) ? this.bgImage.naturalWidth : 937;
                const H = (this.bgImage && this.bgImage.naturalHeight) ? this.bgImage.naturalHeight : 1024;

                canvas.width = W;
                canvas.height = H;

                // 1. Draw Background Poster Image
                if (this.bgImage && this.bgImage.complete && this.bgImage.naturalWidth) {
                    ctx.drawImage(this.bgImage, 0, 0, W, H);
                } else {
                    ctx.fillStyle = '#faf7f2';
                    ctx.fillRect(0, 0, W, H);
                }

                // 2. Format test name: "Dr. [Name]" with NO SPECIALTY
                const displayName = this.formatDoctorName(this.testDoctorName);

                // 3. Compute Coordinates from Percentages
                const targetY = Math.round(H * (this.yPercent / 100));
                const targetX = Math.round(W * (this.xPercent / 100));
                const maxTextWidth = Math.round(W * (this.maxWidthPercent / 100));

                const fontChoice = this.fontFamily === 'Inter'
                    ? 'Inter, system-ui, sans-serif'
                    : '"PlayfairDisplay", Georgia, "Times New Roman", serif';

                let baseFontSize = Math.round(W * (this.fontSizePercent / 100));
                const minFontSize = Math.round(W * 0.018);

                ctx.save();
                ctx.textAlign = this.textAlign;
                ctx.textBaseline = 'alphabetic';
                ctx.fillStyle = this.textColor;

                ctx.font = `bold ${baseFontSize}px ${fontChoice}`;
                while (ctx.measureText(displayName).width > maxTextWidth && baseFontSize > minFontSize) {
                    baseFontSize -= 1;
                    ctx.font = `bold ${baseFontSize}px ${fontChoice}`;
                }

                // Draw Name
                ctx.fillText(displayName, targetX, targetY);
                ctx.restore();

                // 4. Draw Guide Lines if Toggled
                if (this.showGuides) {
                    ctx.save();
                    ctx.lineWidth = 1.5;
                    ctx.setLineDash([6, 4]);

                    // Horizontal Baseline Guide (Red)
                    ctx.strokeStyle = 'rgba(239, 68, 68, 0.75)';
                    ctx.beginPath();
                    ctx.moveTo(0, targetY);
                    ctx.lineTo(W, targetY);
                    ctx.stroke();

                    // Vertical Center Guide (Cyan)
                    ctx.strokeStyle = 'rgba(6, 182, 212, 0.75)';
                    ctx.beginPath();
                    ctx.moveTo(targetX, 0);
                    ctx.lineTo(targetX, H);
                    ctx.stroke();

                    // Max width boundary markers
                    ctx.strokeStyle = 'rgba(168, 85, 247, 0.55)';
                    let boxX = targetX - (maxTextWidth / 2);
                    if (this.textAlign === 'left') {
                        boxX = targetX;
                    } else if (this.textAlign === 'right') {
                        boxX = targetX - maxTextWidth;
                    }
                    ctx.strokeRect(boxX, targetY - baseFontSize, maxTextWidth, baseFontSize * 1.25);

                    ctx.restore();
                }
            },

            downloadSampleCard() {
                const canvas = this.$refs.canvas;
                if (!canvas) return;
                const a = document.createElement('a');
                a.download = `preview_template.png`;
                a.href = canvas.toDataURL('image/png');
                a.click();
            }
        }));
    });
</script>
