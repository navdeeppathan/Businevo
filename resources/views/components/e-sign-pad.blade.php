@props([
    'action',
    'defaultName' => '',
    'submitLabel' => 'Sign Electronically',
    'buttonClass' => 'px-4 py-2 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold',
])

<form method="POST" action="{{ $action }}" enctype="multipart/form-data"
      x-data="{
          mode: 'typed',
          drawing: false,
          hasDrawn: false,
          drawnData: '',
          ctx: null,
          initPad() {
              const canvas = this.$refs.sigCanvas;
              if (!canvas) return;
              this.ctx = canvas.getContext('2d');
              this.ctx.lineWidth = 2.2;
              this.ctx.lineCap = 'round';
              this.ctx.strokeStyle = '#163A3A';
          },
          getPos(e) {
              const rect = this.$refs.sigCanvas.getBoundingClientRect();
              const touch = e.touches ? e.touches[0] : e;
              return {
                  x: (touch.clientX - rect.left) * (this.$refs.sigCanvas.width / rect.width),
                  y: (touch.clientY - rect.top) * (this.$refs.sigCanvas.height / rect.height)
              };
          },
          startDraw(e) {
              if (!this.ctx) this.initPad();
              this.drawing = true;
              const p = this.getPos(e);
              this.ctx.beginPath();
              this.ctx.moveTo(p.x, p.y);
          },
          moveDraw(e) {
              if (!this.drawing) return;
              e.preventDefault();
              const p = this.getPos(e);
              this.ctx.lineTo(p.x, p.y);
              this.ctx.stroke();
              this.hasDrawn = true;
              this.drawnData = this.$refs.sigCanvas.toDataURL('image/png');
          },
          endDraw() {
              if (!this.drawing) return;
              this.drawing = false;
              if (this.hasDrawn) {
                  this.drawnData = this.$refs.sigCanvas.toDataURL('image/png');
              }
          },
          clearPad() {
              if (!this.ctx) this.initPad();
              this.ctx.clearRect(0, 0, this.$refs.sigCanvas.width, this.$refs.sigCanvas.height);
              this.hasDrawn = false;
              this.drawnData = '';
          }
      }"
      x-init="$nextTick(() => initPad())"
      class="space-y-3 pt-3 border-t border-[#E2E8F0] text-xs">
    @csrf
    <input type="hidden" name="signature_type" :value="mode">
    <input type="hidden" name="signature_drawn" :value="drawnData">

    {{-- 3 E-Signature Mode Tabs --}}
    <div class="flex flex-wrap gap-2">
        <button type="button" @click="mode = 'typed'"
                :class="mode === 'typed' ? 'bg-[#0F766E] text-white border-[#0F766E]' : 'bg-white text-[#526568] border-[#E2E8F0]'"
                class="px-3 py-1.5 rounded-[6px] border font-semibold inline-flex items-center gap-1.5 transition">
            <i class="fa-solid fa-keyboard"></i> Type Name
        </button>
        <button type="button" @click="mode = 'drawn'; $nextTick(() => initPad())"
                :class="mode === 'drawn' ? 'bg-[#0F766E] text-white border-[#0F766E]' : 'bg-white text-[#526568] border-[#E2E8F0]'"
                class="px-3 py-1.5 rounded-[6px] border font-semibold inline-flex items-center gap-1.5 transition">
            <i class="fa-solid fa-pen-nib"></i> Draw with Cursor
        </button>
        <button type="button" @click="mode = 'uploaded'"
                :class="mode === 'uploaded' ? 'bg-[#0F766E] text-white border-[#0F766E]' : 'bg-white text-[#526568] border-[#E2E8F0]'"
                class="px-3 py-1.5 rounded-[6px] border font-semibold inline-flex items-center gap-1.5 transition">
            <i class="fa-regular fa-image"></i> Upload Signature Image
        </button>
    </div>

    <div>
        <label class="block font-semibold text-[#163A3A] mb-1">Full Name of Signatory *</label>
        <input type="text" name="signed_by" value="{{ old('signed_by', $defaultName) }}" required placeholder="Type your full name"
               class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] bg-white">
    </div>

    {{-- Mode 2: Live Cursor / Touch Signature Pad --}}
    <div x-show="mode === 'drawn'" class="space-y-1.5" style="display: none;">
        <div class="flex items-center justify-between">
            <label class="font-semibold text-[#163A3A]">Draw Your Signature Below</label>
            <button type="button" @click="clearPad()" class="text-[11px] text-red-600 hover:underline font-semibold">Clear Pad</button>
        </div>
        <canvas x-ref="sigCanvas" width="520" height="140"
                @mousedown="startDraw($event)" @mousemove="moveDraw($event)" @mouseup="endDraw()" @mouseleave="endDraw()"
                @touchstart.prevent="startDraw($event)" @touchmove.prevent="moveDraw($event)" @touchend="endDraw()"
                class="w-full max-w-lg h-32 bg-white border-2 border-dashed border-[#CBD5E1] rounded-[8px] cursor-crosshair touch-none"></canvas>
    </div>

    {{-- Mode 3: Upload Signature Image --}}
    <div x-show="mode === 'uploaded'" class="space-y-1" style="display: none;">
        <label class="block font-semibold text-[#163A3A]">Upload Signature Image (PNG / JPG, Max 2 MB)</label>
        <input type="file" name="signature_image" accept="image/png,image/jpeg,image/webp" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] bg-white">
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
        <label class="inline-flex items-center gap-2 cursor-pointer text-[#526568]">
            <input type="checkbox" name="agree_terms" value="1" required class="accent-[#0F766E]">
            <span>I agree to the engagement terms and confirm my electronic signature is binding.</span>
        </label>
        <button type="submit" class="{{ $buttonClass }}">
            <i class="fa-solid fa-signature mr-1"></i> {{ $submitLabel }}
        </button>
    </div>
</form>
