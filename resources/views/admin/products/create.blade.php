@extends('layouts.admin')

@section('content')
<div class="mb-8">
    <a href="{{ route('products.index') }}" class="text-xs font-bold text-pharma-accent hover:underline mb-2 block">&larr; Back to Products</a>
    <h1 class="text-3xl font-extrabold text-pharma-navy">Add New Product</h1>
</div>

<div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 sm:p-8" x-data="productForm()">
    <form action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Product Name -->
            <div>
                <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Product Name</label>
                <input type="text" name="name" id="name" required value="{{ old('name') }}" placeholder="e.g. Paracip 650" 
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white @error('name') border-red-500 @enderror">
                @error('name')
                    <p class="text-xs text-red-500 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <!-- HSN Code -->
            <div>
                <label for="hsn_code" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">HSN Code <span class="font-normal text-slate-400 normal-case">(optional)</span></label>
                <input type="text" name="hsn_code" id="hsn_code" value="{{ old('hsn_code') }}" placeholder="e.g. 300490" 
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white @error('hsn_code') border-red-500 @enderror">
                @error('hsn_code')
                    <p class="text-xs text-red-500 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <!-- Chemical Salt Dropdown -->
            <div>
                <label for="salt_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Salt / Chemical Composition</label>
                <select name="salt_id" id="salt_id" required
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white transition @error('salt_id') border-red-500 @enderror">
                    <option value="">Select a Salt</option>
                    @foreach($salts as $salt)
                        <option value="{{ $salt->id }}" {{ old('salt_id') == $salt->id ? 'selected' : '' }}>
                            {{ $salt->name }}
                        </option>
                    @endforeach
                </select>
                @error('salt_id')
                    <p class="text-xs text-red-500 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <!-- Company Dropdown (Trigger) -->
            <div>
                <label for="company_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Company (Manufacturer)</label>
                <select name="company_id" id="company_id" required x-model="selectedCompany" @change="fetchDivisions()"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white transition @error('company_id') border-red-500 @enderror">
                    <option value="">Select a Company</option>
                    @foreach($companies as $company)
                        <option value="{{ $company->id }}">
                            {{ $company->name }}
                        </option>
                    @endforeach
                </select>
                @error('company_id')
                    <p class="text-xs text-red-500 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <!-- Division Dropdown (Filtered) -->
            <div>
                <label for="division_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Division</label>
                <select name="division_id" id="division_id" required x-model="selectedDivision" :disabled="!selectedCompany"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white transition @error('division_id') border-red-500 @enderror">
                    <option value="">Select a Division</option>
                    <template x-for="div in divisions" :key="div.id">
                        <option :value="div.id" x-text="div.name" :selected="div.id == selectedDivision"></option>
                    </template>
                </select>
                @error('division_id')
                    <p class="text-xs text-red-500 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <!-- Composition text -->
            <div>
                <label for="composition" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Formulation Composition details</label>
                <input type="text" name="composition" id="composition" required value="{{ old('composition') }}" placeholder="e.g. Paracetamol IP 650mg" 
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white @error('composition') border-red-500 @enderror">
                @error('composition')
                    <p class="text-xs text-red-500 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <!-- Packing -->
            <div>
                <label for="packing" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Packing Size</label>
                <input type="text" name="packing" id="packing" required value="{{ old('packing', '1*10*10') }}" placeholder="e.g. 1*10*10" 
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white @error('packing') border-red-500 @enderror">
                @error('packing')
                    <p class="text-xs text-red-500 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <!-- MRP -->
            <div>
                <label for="mrp" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">MRP Value (₹)</label>
                <input type="number" step="0.01" name="mrp" id="mrp" required value="{{ old('mrp') }}" placeholder="0.00" 
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white @error('mrp') border-red-500 @enderror">
                @error('mrp')
                    <p class="text-xs text-red-500 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <!-- PTR -->
            <div>
                <label for="ptr" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">PTR Value (Price to Retailer) (₹)</label>
                <input type="number" step="0.01" name="ptr" id="ptr" required value="{{ old('ptr') }}" placeholder="0.00" 
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white @error('ptr') border-red-500 @enderror">
                @error('ptr')
                    <p class="text-xs text-red-500 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <!-- PTS -->
            <div>
                <label for="pts" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">PTS Value (Price to Stockist) (₹)</label>
                <input type="number" step="0.01" name="pts" id="pts" required value="{{ old('pts') }}" placeholder="0.00" 
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white @error('pts') border-red-500 @enderror">
                @error('pts')
                    <p class="text-xs text-red-500 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tax % -->
            <div>
                <label for="tax" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Tax (%) <span class="font-normal text-slate-400 normal-case">(optional)</span></label>
                <input type="number" step="0.01" min="0" name="tax" id="tax" value="{{ old('tax') }}" placeholder="e.g. 2.50" 
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white @error('tax') border-red-500 @enderror">
                @error('tax')
                    <p class="text-xs text-red-500 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <!-- Additional Tax % -->
            <div>
                <label for="a_tax" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Additional Tax / A.Tax (%) <span class="font-normal text-slate-400 normal-case">(optional)</span></label>
                <input type="number" step="0.01" min="0" name="a_tax" id="a_tax" value="{{ old('a_tax') }}" placeholder="e.g. 2.50" 
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white @error('a_tax') border-red-500 @enderror">
                @error('a_tax')
                    <p class="text-xs text-red-500 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <!-- Purchase Price -->
            <div>
                <label for="pur" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Purchase Price / Pur (₹) <span class="font-normal text-slate-400 normal-case">(optional)</span></label>
                <input type="number" step="0.01" min="0" name="pur" id="pur" value="{{ old('pur') }}" placeholder="0.00" 
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white @error('pur') border-red-500 @enderror">
                @error('pur')
                    <p class="text-xs text-red-500 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <!-- Stock Qty -->
            <div>
                <label for="stock_qty" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Inventory Stock Quantity</label>
                <input type="number" name="stock_qty" id="stock_qty" required value="{{ old('stock_qty', 0) }}" placeholder="0" 
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white @error('stock_qty') border-red-500 @enderror">
                @error('stock_qty')
                    <p class="text-xs text-red-500 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <!-- Product Image Upload / URL -->
            <div x-data="imageInput('image', 'upload', '', '')" class="space-y-3">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Product Formulation Image</label>

                <!-- Tab Toggle -->
                <div class="flex rounded-xl overflow-hidden border border-slate-200 w-fit text-xs font-semibold">
                    <button type="button"
                        @click="mode = 'upload'; clearUrl()"
                        :class="mode === 'upload' ? 'bg-pharma-accent text-white' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'"
                        class="px-4 py-2 transition">
                        📁 Upload File
                    </button>
                    <button type="button"
                        @click="mode = 'url'; clearFile()"
                        :class="mode === 'url' ? 'bg-pharma-accent text-white' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'"
                        class="px-4 py-2 transition border-l border-slate-200">
                        🔗 Image URL
                    </button>
                </div>

                <!-- Upload Panel -->
                <div x-show="mode === 'upload'" x-transition>
                    <div class="mb-2 w-20 h-20 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-center text-2xl overflow-hidden" x-show="preview">
                        <img :src="preview" alt="Preview" class="w-full h-full object-cover">
                    </div>
                    <label class="flex flex-col items-center justify-center w-full h-24 border-2 border-dashed border-slate-300 rounded-xl cursor-pointer hover:border-pharma-accent hover:bg-blue-50/50 transition">
                        <span class="text-xl mb-1">🖼️</span>
                        <span class="text-xs text-slate-500 font-semibold" x-text="fileName || 'Click to choose image (Max 2MB)'"></span>
                        <input type="file" name="image" id="image" accept="image/*" class="hidden"
                               @change="handleFile($event)">
                    </label>
                    <p class="text-[10px] text-slate-400 mt-1">Supports JPG, PNG, WEBP, GIF.</p>
                    @error('image')
                        <p class="text-xs text-red-500 mt-1 font-semibold">{{ $message }}</p>
                    @enderror
                </div>

                <!-- URL Panel -->
                <div x-show="mode === 'url'" x-transition>
                    <div class="mb-2 w-20 h-20 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-center text-2xl overflow-hidden" x-show="urlPreview">
                        <img :src="urlPreview" alt="Preview" class="w-full h-full object-cover" @@error="urlPreview = ''">
                    </div>
                    <input type="url" name="image_url" id="image_url" placeholder="https://example.com/product.jpg"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white"
                           @input.debounce.500ms="urlPreview = $event.target.value">
                    <p class="text-[10px] text-slate-400 mt-1">Paste a direct image URL. Preview will appear above.</p>
                    @error('image_url')
                        <p class="text-xs text-red-500 mt-1 font-semibold">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Sale Type -->
            <div>
                <label for="product_type" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Sale Type</label>
                <select name="product_type" id="product_type" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white transition">
                    <option value="">Auto-detect (recommended)</option>
                    <option value="rx" {{ old('product_type') === 'rx' ? 'selected' : '' }}>Prescription (Rx) - licensed retailers only</option>
                    <option value="otc" {{ old('product_type') === 'otc' ? 'selected' : '' }}>Wellness / OTC - anyone can order</option>
                    <option value="home_care" {{ old('product_type') === 'home_care' ? 'selected' : '' }}>Home care - anyone can order</option>
                </select>
                <p class="text-[11px] text-slate-400 mt-1">Rx items need a Drug License at checkout. OTC and home care items do not.</p>
            </div>

            <!-- Bulk pack (home care / wellness items sold in cartons) -->
            <div>
                <label for="bulk_pack_qty" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Pieces per Bulk Pack <span class="normal-case font-medium text-slate-400">(optional)</span></label>
                <input type="number" min="2" name="bulk_pack_qty" id="bulk_pack_qty" value="{{ old('bulk_pack_qty') }}" placeholder="e.g. 12 (leave empty = sold by piece only)"
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white @error('bulk_pack_qty') border-red-500 @enderror">
                <p class="text-[11px] text-slate-400 mt-1">For Home Care items: customers can order single pieces or a bulk pack of this size at the same per-piece price.</p>
                @error('bulk_pack_qty') <p class="text-xs text-red-500 mt-1 font-semibold">{{ $message }}</p> @enderror
            </div>

            <!-- Active Toggle -->
            <div class="flex items-center">
                <input type="checkbox" name="is_active" id="is_active" value="1" checked
                       class="w-4 h-4 rounded bg-slate-100 border-slate-300 text-pharma-accent focus:ring-pharma-accent">
                <label for="is_active" class="ml-2 block text-xs font-bold uppercase tracking-wider text-slate-700 cursor-pointer">
                    Active Status
                </label>
            </div>
        </div>

        <!-- Actions -->
        <div class="pt-4 border-t border-slate-100 flex items-center space-x-3">
            <button type="submit" class="px-6 py-2.5 bg-pharma-accent text-white font-bold text-sm rounded-xl hover:bg-blue-700 transition shadow-md">
                Save Product
            </button>
            <a href="{{ route('products.index') }}" class="px-6 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm rounded-xl transition border border-slate-200">
                Cancel
            </a>
        </div>
    </form>
</div>

<script>
    function productForm() {
        return {
            selectedCompany: '{{ old('company_id') }}',
            selectedDivision: '{{ old('division_id') }}',
            divisions: [],
            
            init() {
                if (this.selectedCompany) {
                    this.fetchDivisions();
                }
            },
            
            fetchDivisions() {
                if (!this.selectedCompany) {
                    this.divisions = [];
                    return;
                }
                
                fetch(`/admin/divisions/by-company?company_id=${this.selectedCompany}`)
                    .then(response => response.json())
                    .then(data => {
                        this.divisions = data;
                        
                        // Wait for Alpine to render template options before binding division
                        this.$nextTick(() => {
                            this.selectedDivision = '{{ old('division_id') }}';
                        });
                    });
            }
        }
    }

    function imageInput(fieldName, initMode, existingImageSrc, initUrlPreview) {
        return {
            mode: initMode || 'upload',
            preview: null,
            urlPreview: initUrlPreview || '',
            existingImageSrc: existingImageSrc || '',
            fileName: '',
            handleFile(event) {
                const file = event.target.files[0];
                if (!file) return;
                this.fileName = file.name;
                const reader = new FileReader();
                reader.onload = (e) => { this.preview = e.target.result; };
                reader.readAsDataURL(file);
            },
            clearFile() {
                this.preview = null;
                this.fileName = '';
                const inp = document.getElementById(fieldName);
                if (inp) inp.value = '';
            },
            clearUrl() {
                this.urlPreview = '';
                const inp = document.getElementById(fieldName + '_url');
                if (inp) inp.value = '';
            }
        };
    }
</script>
@endsection
