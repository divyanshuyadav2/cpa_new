@extends('layouts.app')

@php
    $company = setting('company_name', 'Chitranshu Pharmaceuticals Agency');
    $saltName = $product->salt?->name;
    $seoTitle = $product->name . ($saltName ? " ({$saltName})" : '') . " – Wholesale | {$company}";
    $seoDesc = "Buy {$product->name}" . ($product->composition ? " ({$product->composition})" : '') . ($product->packing ? ", pack {$product->packing}" : '') . ($product->company?->name ? " by {$product->company->name}" : '') . ($product->mrp ? ", MRP ₹" . number_format($product->mrp, 2) : '') . ". Wholesale supply from {$company}.";
    $seoImage = media_url($product->image) ?: asset('images/cpa_logo_blue.png');
@endphp

@section('title', $seoTitle)
@section('meta_description', \Illuminate\Support\Str::limit($seoDesc, 158))
@section('canonical', route('public.products.show', $product->id))
@section('og_image', $seoImage)

@push('head')
<script type="application/ld+json">
{!! json_encode(array_filter([
    '@' . 'context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $product->name,
    'description' => $seoDesc,
    'image' => $seoImage,
    'sku' => (string) $product->id,
    'brand' => $product->company?->name ? ['@type' => 'Brand', 'name' => $product->company->name] : null,
    'category' => $saltName,
    'offers' => $product->mrp ? [
        '@type' => 'Offer', 'priceCurrency' => 'INR', 'price' => (string) $product->mrp,
        'availability' => 'https://schema.org/InStock',
        'url' => route('public.products.show', $product->id),
        'seller' => ['@type' => 'Organization', 'name' => $company],
    ] : null,
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush

@section('content')
<div class="bg-slate-100 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Back Link -->
        <a href="{{ route('public.products.index') }}" class="inline-flex items-center text-sm font-bold text-pharma-accent hover:text-pharma-navy mb-6">
            &larr; Back to Catalog
        </a>

        <!-- Product Main Card -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden mb-12">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 p-6 sm:p-8">
                
                <!-- Left: Product Image -->
                <div class="bg-slate-50 border border-slate-200 rounded-2xl flex items-center justify-center p-8 text-8xl h-96 relative">
                    @if($product->image)
                        <img src="{{ media_url($product->image) }}" alt="{{ $product->name }}" class="w-full h-full object-contain rounded-xl">
                    @else
                        💊
                    @endif
                </div>

                <!-- Right: Product Information -->
                <div class="flex flex-col">
                    <!-- Brand info -->
                    <span class="inline-flex items-center px-3 py-1 rounded-md text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200 w-fit">
                        {{ $product->company?->name ?? 'N/A' }} &bull; {{ $product->division?->name ?? 'N/A' }}
                    </span>

                    <h1 class="text-3xl sm:text-4xl font-extrabold text-pharma-navy mt-4 leading-tight">
                        {{ $product->name }}
                    </h1>
                    
                    <!-- Composition -->
                    <p class="text-sm font-semibold text-slate-700 mt-2">
                        Composition: <span class="text-pharma-accent">{{ $product->composition }}</span>
                    </p>

                    <div class="mt-4 flex items-center space-x-6">
                        <span class="text-xs text-slate-500 font-bold uppercase">Packing: <span class="text-slate-800 font-semibold italic">{{ $product->packing }}</span></span>
                        @if($product->salt?->name)
                            <span class="text-xs text-slate-500 font-bold uppercase">Chemical Salt: <a href="{{ route('public.salts.show', [$product->salt->id, \Illuminate\Support\Str::slug($product->salt->name)]) }}" class="text-pharma-accent font-semibold hover:underline">{{ $product->salt->name }}</a></span>
                        @endif
                    </div>

                    <!-- Description (if any) -->
                    @if($product->salt?->description)
                        <div class="mt-6 p-4 bg-pharma-light/50 border border-pharma-light rounded-xl">
                            <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Salt Information</h4>
                            <p class="text-xs text-slate-600 leading-relaxed">{{ $product->salt->description }}</p>
                        </div>
                    @endif

                    <!-- Restricted Schedule Warning -->
                    @if($product->is_restricted_schedule)
                        <div class="mt-4 p-3.5 bg-rose-50 border border-rose-200 rounded-xl flex items-start gap-2.5 text-xs text-rose-900 leading-relaxed shadow-sm">
                            <span class="inline-flex items-center px-2 py-0.5 rounded bg-rose-600 text-white font-extrabold text-[10px] uppercase tracking-wider shrink-0 mt-0.5">
                                Schedule Drug
                            </span>
                            <div>
                                <span class="font-bold block">[Prescription Medicine - Retail D.L. Mandatory]</span>
                                <span class="text-rose-800">In compliance with the Drugs and Cosmetics Act, 1940, supply is strictly restricted to licensed pharmacies and healthcare institutions holding a valid Drug License (Form 20/21).</span>
                            </div>
                        </div>
                    @endif

                    <!-- Price Display (MRP Only) -->
                    <div class="mt-6 bg-slate-50 border border-slate-200 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-inner">
                        <div>
                            <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Maximum Retail Price (MRP)</span>
                            <div class="flex items-baseline gap-2 mt-1 flex-wrap">
                                <span class="text-3xl font-extrabold text-pharma-navy">₹{{ number_format($product->mrp, 2) }}</span>
                                <span class="text-xs text-slate-500 font-semibold">(Inclusive of all taxes)</span>
                                @include('partials.sale-tag', ['type' => $product->product_type])
                            </div>
                        </div>
                        <div>
                            <span class="inline-flex items-center px-3.5 py-1.5 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Available in Stock
                            </span>
                        </div>
                    </div>

                    <!-- Cart and Inventory controls -->
                    <div class="mt-8 pt-6 border-t border-slate-200 mt-auto">
                        <form action="{{ route('cart.add') }}" method="POST" class="flex flex-col sm:flex-row gap-4 items-stretch sm:items-center">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            
                            @if($product->product_type === 'home_care' && $product->bulk_pack_qty)
                            <div class="flex items-center border border-slate-300 rounded-xl overflow-hidden bg-white shadow-sm self-start">
                                <span class="px-4 py-2 text-xs font-bold text-slate-500 uppercase bg-slate-50 border-r border-slate-200">Buy</span>
                                <select name="unit" class="px-3 py-2 text-sm font-bold focus:outline-none bg-white">
                                    <option value="Piece">Single piece &ndash; &#8377;{{ number_format($product->mrp, 2) }}</option>
                                    <option value="Bulk">Bulk pack of {{ $product->bulk_pack_qty }} &ndash; &#8377;{{ number_format($product->mrp * $product->bulk_pack_qty, 2) }}</option>
                                </select>
                            </div>
                            @endif

                            <div class="flex items-center border border-slate-300 rounded-xl overflow-hidden bg-white shadow-sm self-start">
                                <span class="px-4 py-2 text-xs font-bold text-slate-500 uppercase bg-slate-50 border-r border-slate-200">Qty</span>
                                <input type="number" name="quantity" value="1" min="1" 
                                       class="w-16 px-3 py-2 text-sm font-bold text-center focus:outline-none">
                            </div>

                            <button type="submit" class="flex-grow py-3 px-6 bg-gradient-to-r from-pharma-accent to-pharma-navy text-white text-sm font-bold rounded-xl hover:opacity-95 transition shadow-md text-center">
                                Add to Cart Drawer
                            </button>
                        </form>
                    </div>

                </div>

            </div>
        </div>

        <!-- Related Products Section -->
        @if(!$relatedProducts->isEmpty())
            <div>
                <h3 class="text-2xl font-extrabold text-pharma-navy mb-6">Related Formulations</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach($relatedProducts as $rel)
                        <div class="flex flex-col bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden hover:shadow-md transition">
                            <div class="h-40 bg-slate-50 flex items-center justify-center text-3xl">
                                @if($rel->image)
                                    <img src="{{ media_url($rel->image) }}" class="w-full h-full object-cover">
                                @else
                                    💊
                                @endif
                            </div>
                            <div class="p-4 flex-grow flex flex-col">
                                <span class="text-[9px] font-bold text-pharma-gold uppercase tracking-wider">{{ $rel->company?->name ?? 'N/A' }}</span>
                                <h4 class="text-sm font-bold text-slate-800 mt-1 truncate">
                                    <a href="{{ route('public.products.show', $rel->id) }}" class="hover:text-pharma-accent">{{ $rel->name }}</a>
                                </h4>
                                <p class="text-xs text-slate-400 mt-1 italic">Packing: {{ $rel->packing }}</p>
                                
                                <div class="mt-4 pt-3 border-t border-slate-100 flex justify-between items-center mt-auto">
                                    <div>
                                        <span class="text-sm font-extrabold text-pharma-navy">₹{{ number_format($rel->mrp, 2) }}</span>
                                        @include('partials.sale-tag', ['type' => $rel->product_type, 'class' => 'mt-0.5'])
                                    </div>
                                    <a href="{{ route('public.products.show', $rel->id) }}" class="text-xs font-bold text-pharma-accent hover:text-pharma-navy">
                                        View Details &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

    </div>
</div>
@endsection
