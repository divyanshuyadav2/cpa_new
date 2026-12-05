@extends('layouts.admin')

@section('content')
<div class="flex flex-col xl:flex-row justify-between items-start xl:items-center mb-8 gap-4">
    <div>
        <h1 class="text-3xl font-extrabold text-pharma-navy">Products Management</h1>
        <p class="text-sm text-slate-500 mt-1">Add, edit, filter, or bulk-import products in the system.</p>
    </div>
    
    <div class="flex flex-wrap gap-3">
        <!-- Dynamic CSV Import Button -->
        <a href="{{ route('products.export') }}" class="px-5 py-3 bg-green-600 text-white font-bold text-sm rounded-xl hover:bg-green-700 transition shadow-md flex items-center">
            <i class="fas fa-file-export mr-2"></i> Export Products (CSV)
        </a>

        <a href="{{ route('products.import.index') }}" class="px-5 py-3 bg-slate-800 text-white font-bold text-sm rounded-xl hover:bg-slate-900 transition shadow-md flex items-center">
            <i class="fas fa-file-csv mr-2"></i> Import Products (CSV)
        </a>

        <a href="{{ route('products.create') }}" class="px-5 py-3 bg-pharma-accent text-white font-bold text-sm rounded-xl hover:bg-blue-700 transition shadow-md flex items-center">
            + Add New Product
        </a>
    </div>
</div>

{{-- Import Result Flash Messages --}}
@if(session('import_success'))
    <div class="mb-4 p-4 rounded-xl bg-green-50 border border-green-300 text-green-800 text-sm font-medium flex items-start gap-2">
        <svg class="w-5 h-5 text-green-500 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
        <div>
            <p>{{ session('import_success') }}</p>
            @if(session('import_errors') && count(session('import_errors')))
                <ul class="mt-2 list-disc list-inside text-xs text-red-700 space-y-0.5">
                    @foreach(session('import_errors') as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endif
@if(session('success'))
    <div class="mb-4 p-4 rounded-xl bg-green-50 border border-green-300 text-green-800 text-sm font-medium">
        ✅ {{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div class="mb-4 p-4 rounded-xl bg-red-50 border border-red-300 text-red-800 text-sm font-medium">
        ❌ {{ session('error') }}
    </div>
@endif

<!-- Filters Bar Card -->
<div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm mb-6">
    <form action="{{ route('products.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3" id="admin-product-filter">
        <!-- Search Keyword -->
        <div class="lg:col-span-2">
            <label for="search" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Search Products</label>
            <div class="relative">
                <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Name, HSN, composition, salt..."
                       class="w-full bg-slate-50 border border-slate-200 rounded-lg pl-9 pr-8 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white transition">
                <span class="absolute left-3 top-2.5 text-slate-400 text-xs">🔍</span>
                @if(request('search'))
                    <a href="{{ route('products.index', request()->except('search')) }}" class="absolute right-3 top-2 text-slate-400 hover:text-slate-600 font-bold text-sm" title="Clear search">×</a>
                @endif
            </div>
        </div>

        <!-- Company Filter -->
        <div>
            <label for="company_id" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Company</label>
            <select name="company_id" id="company_id" onchange="document.getElementById('admin-product-filter').submit()"
                    class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white transition">
                <option value="">All Companies</option>
                @foreach($companies as $company)
                    <option value="{{ $company->id }}" {{ request('company_id') == $company->id ? 'selected' : '' }}>
                        {{ $company->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Division Filter -->
        <div>
            <label for="division_id" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Division</label>
            <select name="division_id" id="division_id" onchange="document.getElementById('admin-product-filter').submit()"
                    class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white transition">
                <option value="">All Divisions</option>
                @foreach($divisions as $div)
                    <option value="{{ $div->id }}" {{ request('division_id') == $div->id ? 'selected' : '' }}>
                        {{ $div->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Status Filter -->
        <div>
            <label for="status" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Status</label>
            <select name="status" id="status" onchange="document.getElementById('admin-product-filter').submit()"
                    class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white transition">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active Only</option>
                <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive Only</option>
            </select>
        </div>

        <!-- Stock Filter & Buttons -->
        <div>
            <label for="stock" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Stock Level</label>
            <select name="stock" id="stock" onchange="document.getElementById('admin-product-filter').submit()"
                    class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white transition">
                <option value="">All Stock</option>
                <option value="in_stock" {{ request('stock') == 'in_stock' ? 'selected' : '' }}>In Stock (>0)</option>
                <option value="low_stock" {{ request('stock') == 'low_stock' ? 'selected' : '' }}>Low Stock (<10)</option>
                <option value="out_of_stock" {{ request('stock') == 'out_of_stock' ? 'selected' : '' }}>Out of Stock (0)</option>
            </select>
        </div>
        
        <!-- Sale Type Filter -->
        <div>
            <label for="product_type" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Sale Type</label>
            <select name="product_type" id="product_type" onchange="document.getElementById('admin-product-filter').submit()"
                    class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-pharma-accent focus:bg-white transition">
                <option value="">All Types</option>
                <option value="rx" {{ request('product_type') == 'rx' ? 'selected' : '' }}>Prescription (Rx)</option>
                <option value="otc" {{ request('product_type') == 'otc' ? 'selected' : '' }}>Wellness / OTC</option>
                <option value="home_care" {{ request('product_type') == 'home_care' ? 'selected' : '' }}>Home Care</option>
            </select>
        </div>

        <!-- Apply / Reset Action buttons -->
        <div class="lg:col-span-6 flex items-center justify-between pt-2 border-t border-slate-100">
            <div class="text-xs text-slate-500">
                @if(request()->anyFilled(['search', 'company_id', 'division_id', 'status', 'stock', 'product_type']))
                    Showing <strong>{{ $products->total() }}</strong> {{ Str::plural('product', $products->total()) }} matching filter criteria.
                @endif
            </div>
            <div class="flex items-center space-x-2">
                <button type="submit" class="px-4 py-1.5 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-lg transition shadow-sm">
                    Apply Filters
                </button>
                @if(request()->anyFilled(['search', 'company_id', 'division_id', 'status', 'stock']))
                    <a href="{{ route('products.index') }}" class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold rounded-lg border border-red-200 transition">
                        Reset All Filters
                    </a>
                @endif
            </div>
        </div>
    </form>
</div>

<!-- Table Card -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    @if($products->isEmpty())
        <div class="p-12 text-center text-slate-400">
            <span class="text-4xl block mb-3">💊</span>
            @if(request()->anyFilled(['search', 'company_id', 'division_id', 'status', 'stock', 'product_type']))
                No products found matching your filter criteria. <br>
                <a href="{{ route('products.index') }}" class="mt-3 inline-block px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-lg border border-slate-200 transition">Reset All Filters</a>
            @else
                No products registered yet. Click "+ Add New Product" to get started.
            @endif
        </div>
    @else
        <form id="bulk-type-form" method="POST" action="{{ route('products.bulk-type') }}">@csrf</form>
        <div class="flex flex-wrap items-center gap-2 px-4 py-3 border-b border-slate-200 bg-slate-50/70 text-xs">
            <span class="font-bold text-slate-600">With selected:</span>
            <select name="product_type" form="bulk-type-form" required class="bg-white border border-slate-200 rounded-lg px-3 py-1.5 text-xs">
                <option value="">Set sale type...</option>
                <option value="rx">Prescription (Rx)</option>
                <option value="otc">Wellness / OTC</option>
                <option value="home_care">Home Care</option>
            </select>
            <button type="submit" form="bulk-type-form" class="px-3 py-1.5 bg-pharma-navy text-white font-bold rounded-lg hover:opacity-90 transition">Apply</button>
            <span class="text-slate-400">Only the selected rows on this page are changed.</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-[10px] font-bold text-slate-500 uppercase">
                        <th class="p-4 w-8"><input type="checkbox" onclick="document.querySelectorAll('.bulk-check').forEach(c => c.checked = this.checked)" aria-label="Select all"></th>
                        <th class="p-4 w-16">Image</th>
                        <th class="p-4">Product Details</th>
                        <th class="p-4">Company &amp; Division</th>
                        <th class="p-4">Composition &amp; Salt</th>
                        <th class="p-4">MRP / PTR / PTS</th>
                        <th class="p-4">Tax &amp; Pur. Price</th>
                        <th class="p-4">Stock</th>
                        <th class="p-4">Status</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @foreach($products as $product)
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="p-4"><input type="checkbox" class="bulk-check" name="ids[]" value="{{ $product->id }}" form="bulk-type-form" aria-label="Select {{ $product->name }}"></td>
                            <td class="p-4">
                                <div class="w-10 h-10 bg-slate-50 border border-slate-200 rounded-lg flex items-center justify-center text-lg overflow-hidden flex-shrink-0">
                                    @if($product->image)
                                        <img src="{{ media_url($product->image) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                    @else
                                        💊
                                    @endif
                                </div>
                            </td>
                            <td class="p-4">
                                <strong class="block text-slate-900 leading-tight">{{ $product->name }}</strong>
                                @if($product->hsn_code)
                                    <span class="text-[10px] text-indigo-600 font-semibold bg-indigo-50 border border-indigo-200 px-1.5 py-0.5 rounded mt-0.5 inline-block">HSN: {{ $product->hsn_code }}</span>
                                @endif
                                @if($product->packing)
                                    <span class="text-xs text-slate-400 block mt-0.5">Packing: {{ $product->packing }}</span>
                                @endif
                            </td>
                            <td class="p-4">
                                <span class="block font-semibold text-slate-700 leading-tight">{{ $product->company->name ?? '—' }}</span>
                                <span class="text-xs text-slate-500">Div: {{ $product->division->name ?? '—' }}</span>
                            </td>
                            <td class="p-4">
                                <span class="block text-xs font-semibold text-slate-700 leading-tight truncate max-w-[180px]">{{ $product->composition ?? '—' }}</span>
                                @if($product->salt)
                                    <span class="text-[10px] text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200 w-fit block mt-1">Salt: {{ $product->salt->name }}</span>
                                @endif
                            </td>
                            <td class="p-4">
                                <div class="text-xs space-y-0.5 leading-none">
                                    <span class="block text-slate-500">MRP: <strong class="text-slate-800">₹{{ number_format($product->mrp, 2) }}</strong></span>
                                    <span class="block text-slate-500">PTR: <strong class="text-slate-800">₹{{ number_format($product->ptr, 2) }}</strong></span>
                                    <span class="block text-slate-500">PTS: <strong class="text-slate-800">₹{{ number_format($product->pts, 2) }}</strong></span>
                                </div>
                            </td>
                            <td class="p-4">
                                <div class="text-xs space-y-0.5 leading-none">
                                    @if($product->tax !== null)
                                        <span class="block text-slate-500">Tax: <strong class="text-slate-800">{{ number_format($product->tax, 2) }}%</strong></span>
                                    @endif
                                    @if($product->a_tax !== null)
                                        <span class="block text-slate-500">A.Tax: <strong class="text-slate-800">{{ number_format($product->a_tax, 2) }}%</strong></span>
                                    @endif
                                    @if($product->pur !== null)
                                        <span class="block text-emerald-600 font-semibold">Pur: <strong>₹{{ number_format($product->pur, 2) }}</strong></span>
                                    @endif
                                    @if($product->tax === null && $product->pur === null)
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </div>
                            </td>
                            <td class="p-4">
                                <span class="inline-flex px-2 py-1 rounded text-xs font-bold {{ $product->stock_qty < 10 ? 'bg-red-100 text-red-800 border border-red-200' : 'bg-slate-100 text-slate-800 border border-slate-200' }}">
                                    {{ $product->stock_qty }} units
                                </span>
                            </td>
                            <td class="p-4">
                                @if($product->product_type === 'rx')
                                    <span class="inline-flex px-2 py-0.5 mb-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Rx</span>
                                @elseif($product->product_type === 'otc')
                                    <span class="inline-flex px-2 py-0.5 mb-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">OTC</span>
                                @else
                                    <span class="inline-flex px-2 py-0.5 mb-1 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200">Home Care</span>
                                @endif
                                <br>
                                @if($product->is_active)
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-green-100 text-green-800 border border-green-200">Active</span>
                                @else
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">Inactive</span>
                                @endif
                            </td>
                            <td class="p-4 text-right flex justify-end items-center space-x-2 h-18">
                                <a href="{{ route('products.edit', $product->id) }}" class="px-2.5 py-1 bg-slate-100 text-slate-700 font-semibold text-xs rounded border border-slate-200 hover:bg-slate-200 transition">
                                    Edit
                                </a>
                                <form action="{{ route('products.destroy', $product->id) }}" method="POST" 
                                      onsubmit="return confirm('Are you sure you want to delete this product?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 bg-red-50 text-red-600 font-semibold text-xs rounded border border-red-200 hover:bg-red-600 hover:text-white transition">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
            {{ $products->links() }}
        </div>
    @endif
</div>
@endsection
