<x-filament-panels::page>
    <div x-data="bulkWhatsAppDispatcher({
        queue: @js($this->queueItems),
        messageTemplate: @entangle('messageTemplate').live,
        selectedTemplateId: @entangle('selectedTemplateId').live,
        templatesMap: @js($this->activeTemplatesMap),
        templateConfig: @js($this->currentTemplateConfig),
        fontUrl: '/fonts/PlayfairDisplay.ttf'
    })" class="space-y-6">

        {{-- Top Bar: Progress & Status Banner --}}
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-xs">
                <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Selected</div>
                <div class="text-2xl font-black text-gray-900 dark:text-white mt-1" x-text="queue.length"></div>
                <div class="text-xs text-gray-500 mt-0.5">Ready in greeting queue</div>
            </div>

            <div class="bg-white dark:bg-gray-900 border border-emerald-200 dark:border-emerald-900/40 rounded-xl p-4 shadow-xs">
                <div class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Dispatched (Sent)</div>
                <div class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1" x-text="sentCount"></div>
                <div class="text-xs text-emerald-600/80 mt-0.5" x-text="sentPercentage + '% completed'"></div>
            </div>

            <div class="bg-white dark:bg-gray-900 border border-amber-200 dark:border-amber-900/40 rounded-xl p-4 shadow-xs">
                <div class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">Remaining Queue</div>
                <div class="text-2xl font-black text-amber-600 dark:text-amber-400 mt-1" x-text="queue.length - sentCount"></div>
                <div class="text-xs text-amber-600/80 mt-0.5">Pending delivery</div>
            </div>

            <div class="bg-white dark:bg-gray-900 border border-purple-200 dark:border-purple-900/40 rounded-xl p-4 shadow-xs">
                <div class="flex items-center justify-between">
                    <div class="text-xs font-semibold uppercase tracking-wider text-purple-600 dark:text-purple-400">Festival Template</div>
                    <a href="{{ route('filament.console.resources.festival-card-templates.index') }}" class="text-[11px] text-purple-600 hover:underline font-bold">Studio ↗</a>
                </div>
                <select wire:model.live="selectedTemplateId" @change="onTemplateSelect($event.target.value)"
                        class="mt-1 w-full text-xs font-bold rounded-lg border-purple-200 dark:border-purple-800 dark:bg-gray-800 text-purple-900 dark:text-purple-300">
                    @foreach($this->activeTemplates as $tmpl)
                        <option value="{{ $tmpl->id }}">{{ $tmpl->name }}</option>
                    @endforeach
                </select>
                <div class="text-xs text-purple-600/80 mt-0.5">Dynamic Placement • No Specialty</div>
            </div>
        </div>

        {{-- Progress Bar --}}
        <div x-show="queue.length > 0" class="w-full bg-gray-200 dark:bg-gray-800 rounded-full h-2.5 overflow-hidden">
            <div class="bg-emerald-500 h-2.5 rounded-full transition-all duration-300"
                 :style="'width: ' + sentPercentage + '%'"></div>
        </div>

        {{-- Main Two-Column Workstation --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- Left Column (7 cols): Interactive Dispatch Cockpit & Live Card Preview --}}
            <div class="lg:col-span-7 space-y-6">

                {{-- The Active Doctor Dispatch Card --}}
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-6 shadow-sm space-y-5">
                    
                    <template x-if="currentDoctor">
                        <div class="space-y-5">
                            {{-- Header: Queue Index & Doctor Details --}}
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 dark:border-gray-800 pb-4">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-purple-100 text-purple-800 dark:bg-purple-950 dark:text-purple-300">
                                            Doctor <span x-text="currentIndex + 1"></span> of <span x-text="queue.length"></span>
                                        </span>
                                        <template x-if="currentDoctor.is_sent">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                                ✓ Sent
                                            </span>
                                        </template>
                                        <template x-if="!currentDoctor.is_valid_phone">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300">
                                                ⚠ Missing Valid Phone
                                            </span>
                                        </template>
                                    </div>
                                    <h2 class="text-xl font-bold text-gray-900 dark:text-white mt-1" x-text="currentDoctor.formatted_name"></h2>
                                    <p class="text-xs text-gray-500 dark:text-gray-400" x-text="'Area: ' + currentDoctor.area + ' • WhatsApp: +' + (currentDoctor.clean_phone || 'None')"></p>
                                </div>

                                {{-- Navigation Controls --}}
                                <div class="flex items-center gap-1.5">
                                    <button type="button" @click="prevDoctor()" :disabled="currentIndex <= 0"
                                            class="px-2.5 py-1.5 text-xs font-medium rounded-lg border border-gray-300 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 disabled:opacity-40 disabled:cursor-not-allowed">
                                        ← Prev
                                    </button>
                                    <button type="button" @click="nextDoctor()" :disabled="currentIndex >= queue.length - 1"
                                            class="px-2.5 py-1.5 text-xs font-medium rounded-lg border border-gray-300 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 disabled:opacity-40 disabled:cursor-not-allowed">
                                        Next →
                                    </button>
                                </div>
                            </div>

                            {{-- Live Card Canvas Preview --}}
                            <div class="relative bg-gray-50 dark:bg-gray-950 rounded-xl p-4 border border-gray-100 dark:border-gray-800 flex flex-col items-center justify-center">
                                <div class="relative max-w-sm w-full rounded-lg shadow-md overflow-hidden bg-white">
                                    <canvas x-ref="cardCanvas" class="w-full h-auto block"></canvas>

                                    {{-- Rendering Spinner --}}
                                    <div x-show="isRendering" class="absolute inset-0 bg-white/70 dark:bg-gray-900/70 flex items-center justify-center backdrop-blur-xs">
                                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-purple-600"></div>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between w-full max-w-sm mt-3 text-xs text-gray-500">
                                    <span x-text="'Template: ' + (templateConfig.name || 'Universal')"></span>
                                    <button type="button" @click="downloadCurrentCard()" class="text-purple-600 hover:underline font-medium">
                                        Download PNG
                                    </button>
                                </div>
                            </div>

                            {{-- The WhatsApp Launch Pad --}}
                            <div class="space-y-3">
                                {{-- Primary Action Button --}}
                                <button type="button"
                                        @click="dispatchCurrentDoctor()"
                                        :disabled="!currentDoctor.is_valid_phone || isDispatching"
                                        class="w-full py-3.5 px-4 bg-emerald-600 hover:bg-emerald-700 disabled:bg-gray-400 text-white font-bold rounded-xl shadow-md flex items-center justify-center gap-3 text-base transition-all transform active:scale-98">
                                    <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24">
                                        <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                                    </svg>
                                    <span>Open WhatsApp Web & Copy Card</span>
                                </button>

                                {{-- Helpful Guidance Alert --}}
                                <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 rounded-xl p-3.5 text-xs text-emerald-800 dark:text-emerald-300">
                                    <div class="font-bold flex items-center gap-1.5">
                                        <span>💡 1-Click Workflow:</span>
                                    </div>
                                    <p class="mt-1">
                                        Clicking the button <strong>copies the custom card image to your clipboard</strong> and opens Dr. <span x-text="currentDoctor.name"></span>'s WhatsApp Web chat with text pre-filled.
                                        Just press <kbd class="px-1.5 py-0.5 bg-white dark:bg-gray-800 border rounded font-mono font-bold shadow-2xs">Ctrl + V</kbd> (or <kbd class="px-1.5 py-0.5 bg-white dark:bg-gray-800 border rounded font-mono font-bold shadow-2xs">Cmd + V</kbd>) and hit <strong>Enter</strong> to send!
                                    </p>
                                </div>

                                {{-- Secondary Action Bar --}}
                                <div class="flex items-center justify-between gap-3 pt-1">
                                    <button type="button" @click="markSentAndNext()" class="text-xs text-emerald-600 hover:text-emerald-700 font-semibold flex items-center gap-1">
                                        <span>Mark Sent & Advance (Space) →</span>
                                    </button>

                                    <button type="button" @click="skipAndNext()" class="text-xs text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                                        Skip this Doctor →
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>

                    <template x-if="!currentDoctor">
                        <div class="py-12 text-center text-gray-500">
                            <div class="text-4xl mb-2">🎉</div>
                            <h3 class="text-lg font-bold text-gray-800 dark:text-gray-200">No doctors selected</h3>
                            <p class="text-sm mt-1">Select doctors from the list on the right to start dispatching greetings.</p>
                        </div>
                    </template>
                </div>

                {{-- Message Copy Customizer --}}
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 shadow-sm space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">WhatsApp Message Caption</label>
                        <span class="text-xs text-gray-400">Placeholder: <code class="text-purple-600">{doctor_name}</code></span>
                    </div>

                    <textarea x-model="messageTemplate" rows="4"
                              class="w-full text-sm rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white focus:ring-purple-500 focus:border-purple-500"></textarea>

                    <div class="text-xs text-gray-500">
                        Preview: <em x-text="computedMessagePreview"></em>
                    </div>
                </div>

            </div>

            {{-- Right Column (5 cols): Doctor Queue Directory & Selectors --}}
            <div class="lg:col-span-5 space-y-4">

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Doctor Queue</h3>
                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300"
                              x-text="queue.length + ' queued'"></span>
                    </div>

                    {{-- Search & Filters --}}
                    <div class="space-y-2.5">
                        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search doctor or clinic..."
                               class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />

                        <select wire:model.live="areaFilter" class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="">All Areas</option>
                            @foreach($this->areas as $area)
                                <option value="{{ $area->id }}">{{ $area->name }}</option>
                            @endforeach
                        </select>

                        <div class="flex items-center justify-between text-xs pt-1">
                            <button type="button" wire:click="selectAll" class="text-purple-600 hover:underline font-semibold">
                                Select All Active
                            </button>
                            <button type="button" wire:click="deselectAll" class="text-gray-500 hover:underline">
                                Clear Queue
                            </button>
                        </div>
                    </div>

                    {{-- Scrollable Doctor Queue List --}}
                    <div class="max-h-[520px] overflow-y-auto divide-y divide-gray-100 dark:divide-gray-800 border border-gray-100 dark:border-gray-800 rounded-xl">
                        @forelse($this->availableDoctors as $doc)
                            @php
                                $isSelected = in_array($doc->id, $this->selectedDoctorIds);
                                $isSent = in_array($doc->id, $this->sentDoctorIds);
                                $cleanPhone = $doc->whatsapp_number;
                            @endphp
                            <div class="p-3 flex items-center justify-between gap-3 text-xs hover:bg-gray-50 dark:hover:bg-gray-800/50 cursor-pointer {{ $isSelected ? 'bg-purple-50/40 dark:bg-purple-950/20' : '' }}"
                                 wire:click="toggleDoctor({{ $doc->id }})">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <input type="checkbox"
                                           class="rounded border-gray-300 text-purple-600 focus:ring-purple-500"
                                           checked="{{ $isSelected ? 'checked' : '' }}" />
                                    <div class="min-w-0">
                                        <div class="font-bold text-gray-900 dark:text-white truncate">
                                            {{ App\Services\FestivalCardService::formatDoctorName($doc->name) }}
                                        </div>
                                        <div class="text-[11px] text-gray-500 truncate">
                                            {{ $doc->area?->name ?? 'General' }} • {{ $cleanPhone ? '+' . $cleanPhone : 'No Phone' }}
                                        </div>
                                    </div>
                                </div>

                                <div class="shrink-0">
                                    @if($isSent)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                            ✓ Sent
                                        </span>
                                    @elseif(!$cleanPhone)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                                            No Phone
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="p-4 text-center text-xs text-gray-500">
                                No doctors match your search or filter.
                            </div>
                        @endforelse
                    </div>

                    {{-- Quick helper note --}}
                    <div class="text-[11px] text-gray-500">
                        Tip: Customize or create new festival templates in the <a href="{{ route('filament.console.resources.festival-card-templates.index') }}" class="text-purple-600 underline font-semibold">Festival Card Studio</a>.
                    </div>
                </div>

            </div>

        </div>

    </div>

    {{-- Frontend JavaScript Universal Dispatch Engine for WhatsApp Web --}}
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('bulkWhatsAppDispatcher', (config) => ({
                queue: config.queue || [],
                currentIndex: 0,
                messageTemplate: config.messageTemplate || '',
                selectedTemplateId: config.selectedTemplateId,
                templatesMap: config.templatesMap || {},
                templateConfig: config.templateConfig || {},
                fontUrl: config.fontUrl,
                bgImage: null,
                isRendering: false,
                isDispatching: false,
                cachedBlob: null,

                async init() {
                    await this.loadFont();
                    await this.loadTemplateImage(this.templateConfig.image_url);
                    this.renderCurrent();

                    // Watch template ID changes client-side (instant 0ms, zero server calls)
                    this.$watch('selectedTemplateId', async (newId) => {
                        await this.applyTemplate(newId);
                    });

                    // Listen for keyboard navigation
                    window.addEventListener('keydown', (e) => {
                        // Space bar advances when not focused on textarea/input
                        if (e.code === 'Space' && !['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName)) {
                            e.preventDefault();
                            this.markSentAndNext();
                        }
                    });

                    this.$watch('queue', () => {
                        if (this.currentIndex >= this.queue.length) {
                            this.currentIndex = Math.max(0, this.queue.length - 1);
                        }
                        this.renderCurrent();
                    });

                    this.$watch('currentIndex', () => {
                        this.renderCurrent();
                    });
                },

                get currentDoctor() {
                    return this.queue[this.currentIndex] || null;
                },

                get sentCount() {
                    return this.queue.filter(d => d.is_sent).length;
                },

                get sentPercentage() {
                    if (!this.queue.length) return 0;
                    return Math.round((this.sentCount / this.queue.length) * 100);
                },

                get computedMessagePreview() {
                    const doc = this.currentDoctor;
                    const docName = doc ? doc.formatted_name : 'Dr. Doctor';
                    return (this.messageTemplate || '')
                        .replace(/\{doctor_name\}/g, docName)
                        .replace(/\{name\}/g, docName);
                },

                async loadFont() {
                    try {
                        const font = new FontFace('PlayfairDisplay', `url(${this.fontUrl})`);
                        await font.load();
                        document.fonts.add(font);
                    } catch (e) {
                        // quiet fallback
                    }
                },

                async loadTemplateImage(url) {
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

                async applyTemplate(id) {
                    const cfg = this.templatesMap[id];
                    if (cfg) {
                        this.templateConfig = cfg;
                        await this.loadTemplateImage(cfg.image_url);
                        this.renderCurrent();
                    }
                },

                async onTemplateSelect(id) {
                    await this.applyTemplate(id);
                },

                async renderCurrent() {
                    const canvas = this.$refs.cardCanvas;
                    const doc = this.currentDoctor;
                    if (!canvas || !doc) return;

                    this.isRendering = true;
                    const ctx = canvas.getContext('2d');
                    const cfg = this.templateConfig || {};

                    const W = (this.bgImage && this.bgImage.naturalWidth) ? this.bgImage.naturalWidth : 937;
                    const H = (this.bgImage && this.bgImage.naturalHeight) ? this.bgImage.naturalHeight : 1024;
                    canvas.width = W;
                    canvas.height = H;

                    // 1. Draw template background image
                    if (this.bgImage && this.bgImage.complete && this.bgImage.naturalWidth) {
                        ctx.drawImage(this.bgImage, 0, 0, W, H);
                    } else {
                        ctx.fillStyle = '#faf7f2';
                        ctx.fillRect(0, 0, W, H);
                    }

                    // 2. Format name: "Dr. [Name]" with NO SPECIALTY
                    const formattedName = doc.formatted_name;

                    // 3. Proportional parameters from active template
                    const yPercent = cfg.text_y_percent ?? 56.84;
                    const xPercent = cfg.text_x_percent ?? 50.00;
                    const textAlign = cfg.text_align ?? 'center';
                    const textColor = cfg.text_color ?? '#3a1042';
                    const fontChoice = (cfg.font_family === 'Inter')
                        ? 'Inter, system-ui, sans-serif'
                        : '"PlayfairDisplay", Georgia, "Times New Roman", serif';
                    const fontSizePercent = cfg.font_size_percent ?? 3.60;
                    const maxWidthPercent = cfg.max_width_percent ?? 53.00;

                    const targetY = Math.round(H * (yPercent / 100));
                    const targetX = Math.round(W * (xPercent / 100));
                    const maxWidth = Math.round(W * (maxWidthPercent / 100));

                    let fontSize = Math.round(W * (fontSizePercent / 100));
                    const minFontSize = Math.round(W * 0.018);

                    ctx.save();
                    ctx.textAlign = textAlign;
                    ctx.textBaseline = 'alphabetic';
                    ctx.fillStyle = textColor;

                    ctx.font = `bold ${fontSize}px ${fontChoice}`;
                    while (ctx.measureText(formattedName).width > maxWidth && fontSize > minFontSize) {
                        fontSize -= 1;
                        ctx.font = `bold ${fontSize}px ${fontChoice}`;
                    }

                    ctx.fillText(formattedName, targetX, targetY);
                    ctx.restore();

                    // Cache blob for instant clipboard copying
                    canvas.toBlob((blob) => {
                        this.cachedBlob = blob;
                        this.isRendering = false;
                    }, 'image/png', 0.95);
                },

                async dispatchCurrentDoctor() {
                    const doc = this.currentDoctor;
                    if (!doc || !doc.clean_phone) return;

                    this.isDispatching = true;

                    // 1. Copy Card PNG directly to System Clipboard
                    if (this.cachedBlob && navigator.clipboard && window.ClipboardItem) {
                        try {
                            await navigator.clipboard.write([
                                new ClipboardItem({ 'image/png': this.cachedBlob })
                            ]);
                        } catch (err) {
                            console.warn('Clipboard write notice:', err);
                        }
                    }

                    // 2. Build WhatsApp Web chat URL
                    const text = this.computedMessagePreview;
                    const waUrl = `https://web.whatsapp.com/send?phone=${doc.clean_phone}&text=${encodeURIComponent(text)}`;

                    // 3. Open WhatsApp Web window/tab
                    window.open(waUrl, '_blank', 'noopener,noreferrer');

                    // 4. Mark doctor as sent in Livewire
                    doc.is_sent = true;
                    this.$wire.recordSent(doc.id);

                    this.isDispatching = false;
                },

                markSentAndNext() {
                    if (this.currentDoctor) {
                        this.currentDoctor.is_sent = true;
                        this.$wire.recordSent(this.currentDoctor.id);
                    }
                    this.nextDoctor();
                },

                skipAndNext() {
                    if (this.currentDoctor) {
                        this.currentDoctor.is_skipped = true;
                        this.$wire.recordSkipped(this.currentDoctor.id);
                    }
                    this.nextDoctor();
                },

                nextDoctor() {
                    if (this.currentIndex < this.queue.length - 1) {
                        this.currentIndex++;
                    }
                },

                prevDoctor() {
                    if (this.currentIndex > 0) {
                        this.currentIndex--;
                    }
                },

                downloadCurrentCard() {
                    const canvas = this.$refs.cardCanvas;
                    const doc = this.currentDoctor;
                    if (!canvas || !doc) return;

                    const a = document.createElement('a');
                    const tmplName = (this.templateConfig.name || 'Festival').replace(/\s+/g, '_');
                    a.download = `${doc.formatted_name.replace(/\s+/g, '_')}_${tmplName}.png`;
                    a.href = canvas.toDataURL('image/png');
                    a.click();
                }
            }));
        });
    </script>
</x-filament-panels::page>
