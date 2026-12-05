<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /**
     * View the shopping cart page.
     */
    public function view()
    {
        $cart = session()->get('cart', []);
        $total = 0;
        foreach ($cart as $item) {
            $total += $item['qty'] * $item['price'];
        }

        $needsLicense = $this->cartNeedsLicense($cart);

        return view('cart', compact('cart', 'total', 'needsLicense'));
    }

    /**
     * Add a product to the cart.
     */
    public function add(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1|max:10000',
            'unit' => 'nullable|string|in:Piece,Bulk',
        ]);

        $product = Product::with('company')->findOrFail($request->input('product_id'));
        if (!$product->is_active) {
            return redirect()->back()->with('error', "{$product->name} is currently not available for ordering.");
        }

        $qty = (int) $request->input('quantity');

        $cart = session()->get('cart', []);
        if (!is_array($cart)) {
            $cart = [];
        }

        [$unit, $unitPrice] = $this->unitAndPrice($product, $request->input('unit'));

        if (isset($cart[$product->id]) && ($cart[$product->id]['unit'] ?? null) === $unit) {
            $newQty = min(10000, $cart[$product->id]['qty'] + $qty);
            $cart[$product->id]['qty'] = $newQty;
            $cart[$product->id]['price'] = $unitPrice;
        } else {
            $cart[$product->id] = [
                'id' => $product->id,
                'name' => $product->name,
                'packing' => $product->packing,
                'composition' => $product->composition,
                'company' => $product->company?->name ?? 'N/A',
                'price' => $unitPrice,
                'qty' => $qty,
                'unit' => $unit,
                'image' => $product->image,
                'product_type' => $product->product_type ?? Product::TYPE_RX,
            ];
        }

        session()->put('cart', $cart);

        return redirect()->back()->with('success', "{$product->name} added to cart successfully!");
    }

    /**
     * Update quantity of a cart item.
     */
    public function update(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1|max:10000',
        ]);

        $productId = $request->input('product_id');
        $qty = (int) $request->input('quantity');

        $product = Product::findOrFail($productId);
        if (!$product->is_active) {
            return redirect()->back()->with('error', "{$product->name} is currently inactive.");
        }

        $cart = session()->get('cart', []);
        if (!is_array($cart)) {
            $cart = [];
        }

        if (isset($cart[$productId])) {
            $cart[$productId]['qty'] = $qty;
            [, $cart[$productId]['price']] = $this->unitAndPrice($product, $cart[$productId]['unit'] ?? null);
            session()->put('cart', $cart);
            return redirect()->back()->with('success', "Cart updated successfully!");
        }

        return redirect()->back()->with('error', "Product not found in cart.");
    }

    /**
     * Remove a product from the cart.
     */
    public function remove(Request $request)
    {
        $request->validate([
            'product_id' => 'required',
        ]);

        $productId = $request->input('product_id');
        $cart = session()->get('cart', []);
        if (!is_array($cart)) {
            $cart = [];
        }

        if (isset($cart[$productId])) {
            unset($cart[$productId]);
            session()->put('cart', $cart);
            return redirect()->back()->with('success', "Product removed from cart!");
        }

        return redirect()->back()->with('error', "Product not found in cart.");
    }

    /**
     * Handle the checkout and redirect to WhatsApp.
     */
    public function whatsapp(Request $request)
    {
        if ($request->isMethod('get')) {
            return redirect()->route('cart.view');
        }

        $cart = session()->get('cart', []);
        $needsLicense = $this->cartNeedsLicense(is_array($cart) ? $cart : []);

        if ($needsLicense) {
            // Prescription / scheduled items: licensed retailers only (Drug License mandatory).
            $request->validate([
                'store_name'     => 'required|string|min:3|max:255',
                'dl_number'      => 'required|string|min:3|max:100',
                'gst_number'     => 'nullable|string|max:50',
                'city_pincode'   => 'required|string|min:3|max:100',
                'contact_person' => 'required|string|min:2|max:255',
                'phone'          => 'nullable|string|max:25',
                'dl_confirmed'   => 'accepted',
            ], [
                'store_name.required'     => 'Please enter your Pharmacy / Store Name.',
                'store_name.min'          => 'Pharmacy / Store Name must be at least 3 characters.',
                'dl_number.required'      => 'A valid Drug License Number (Form 20/21) is required for wholesale order inquiries.',
                'dl_number.min'           => 'Drug License Number must be at least 3 characters.',
                'city_pincode.required'   => 'Please enter your City and Pincode.',
                'contact_person.required' => 'Please enter the Contact Person name.',
                'dl_confirmed.accepted'   => 'You must confirm that you represent a licensed retail pharmacy / medical establishment with a valid Drug License.',
            ]);
        } else {
            // Wellness / OTC / home-care items: anyone can order, no Drug License needed.
            $request->validate([
                'contact_person' => 'required|string|min:2|max:255',
                'phone'          => 'required|string|min:7|max:25',
                'city_pincode'   => 'required|string|min:3|max:255',
                'store_name'     => 'nullable|string|max:255',
                'dl_number'      => 'nullable|string|max:100',
                'gst_number'     => 'nullable|string|max:50',
            ], [
                'contact_person.required' => 'Please enter your name.',
                'phone.required'          => 'Please enter a phone / WhatsApp number so we can confirm your order.',
                'city_pincode.required'   => 'Please enter your delivery address and pincode.',
            ]);
        }

        if (!is_array($cart) || empty($cart)) {
            return redirect()->route('cart.view')->with('error', 'Your cart is empty.');
        }

        // Helper to sanitize text fields and strip newline/tab injection in WhatsApp URL
        $clean = function (?string $val): string {
            $val = preg_replace('/[\r\n\t]+/', ' ', (string) $val);
            $val = preg_replace('/\s{2,}/', ' ', $val);
            return trim($val);
        };

        $storeName = $clean($request->input('store_name'));
        $dlNumber = $clean($request->input('dl_number'));
        $gstNumber = $clean($request->input('gst_number')) ?: 'N/A';
        $cityPincode = $clean($request->input('city_pincode'));
        $contactPerson = $clean($request->input('contact_person'));
        $phone = $clean($request->input('phone')) ?: 'Via WhatsApp';

        // Authoritative price re-verification, active check, and sanitization from DB
        $total = 0;
        $verifiedItems = [];

        foreach ($cart as $item) {
            if (!is_array($item) || empty($item['id'])) {
                continue;
            }

            $product = Product::with('company')->find($item['id']);
            if (!$product || !$product->is_active) {
                $productName = is_array($item) && !empty($item['name']) ? $item['name'] : 'Selected medicine';
                return redirect()->route('cart.view')->with('error', "{$productName} is currently unavailable or inactive in catalog.");
            }

            $qty = max(1, (int) ($item['qty'] ?? 1));
            [$unit, $unitPrice] = $this->unitAndPrice($product, $item['unit'] ?? null);
            $total += $qty * $unitPrice;

            $verifiedItems[] = [
                'id'          => $product->id,
                'name'        => $product->name,
                'packing'     => $product->packing,
                'composition' => $product->composition,
                'company'     => $product->company?->name ?? 'N/A',
                'price'       => $unitPrice,
                'qty'         => $qty,
                'unit'        => $unit,
                'image'       => $product->image,
                'product_type' => $product->product_type ?? Product::TYPE_RX,
            ];
        }

        if (empty($verifiedItems)) {
            return redirect()->route('cart.view')->with('error', 'Your cart does not contain any valid active items.');
        }

        if ($needsLicense) {
            $notesContent = "B2B Pharmacy Verification:
" .
                "• Store: {$storeName}
" .
                "• D.L. No: {$dlNumber}
" .
                "• GSTIN: {$gstNumber}
" .
                "• City/Pin: {$cityPincode}
" .
                "• Contact: {$contactPerson}
" .
                "• Phone: {$phone}
" .
                "• D.L. Declaration: Confirmed by buyer";
            $customerName = "{$storeName} ({$contactPerson})";
        } else {
            $notesContent = "Direct customer order (wellness / OTC / home care - no Drug License required):
" .
                "• Name: {$contactPerson}
" .
                "• Phone: {$phone}
" .
                "• Delivery address / pin: {$cityPincode}";
            $customerName = $contactPerson;
        }

        // Create Order in Database
        $order = Order::create([
            'customer_name' => $customerName,
            'phone'         => $phone,
            'total'         => $total,
            'status'        => 'Pending',
            'cart'          => $verifiedItems,
            'notes'         => $notesContent,
        ]);

        // Clear Cart
        session()->forget('cart');

        // Build Structured WhatsApp Message Payload
        if ($needsLicense) {
            $message = "📦 *NEW B2B WHOLESALE ORDER INQUIRY*
";
            $message .= "----------------------------------------
";
            $message .= "🏪 *Pharmacy Details:*
";
            $message .= "• Store: {$storeName}
";
            $message .= "• D.L. No: {$dlNumber}
";
            $message .= "• GSTIN: {$gstNumber}
";
            $message .= "• City/Pin: {$cityPincode}
";
            $message .= "• Contact: {$contactPerson}" . ($phone !== 'Via WhatsApp' ? " ({$phone})" : "") . "
";
        } else {
            $message = "🛍️ *NEW CUSTOMER ORDER* (Order #{$order->id})
";
            $message .= "----------------------------------------
";
            $message .= "👤 *Customer Details:*
";
            $message .= "• Name: {$contactPerson}
";
            $message .= "• Phone: {$phone}
";
            $message .= "• Delivery address / pin: {$cityPincode}
";
        }
        $message .= "
📋 *Items Requested:*
";

        $i = 1;
        foreach ($verifiedItems as $item) {
            $packing = !empty($item['packing']) ? " ({$item['packing']})" : "";
            $price = number_format($item['price'], 2);
            $unitText = !empty($item['unit']) ? ' ' . $item['unit'] : '';
            $message .= "{$i}. {$item['name']}{$packing} - Qty: {$item['qty']}{$unitText} (MRP: ₹{$price})
";
            $i++;
        }

        $message .= "----------------------------------------
";
        $message .= $needsLicense
            ? "⚠️ *Note:* This order was initiated from the B2B portal. Please verify the Drug License copy before issuing invoice and dispatch."
            : "ℹ️ *Note:* Wellness / home-care order placed directly by a customer.";

        // Retrieve WhatsApp Number
        $waNumber = setting('whatsapp_number') ?: setting('phone', '8299770727');
        // Clean non-digits
        $waNumber = preg_replace('/[^0-9]/', '', (string) $waNumber);
        if (strlen($waNumber) === 10) {
            $waNumber = '91' . $waNumber;
        }
        if (empty($waNumber)) {
            $waNumber = '918299770727';
        }

        // Build URL redirect
        $url = "https://wa.me/{$waNumber}?text=" . rawurlencode($message);

        return redirect()->away($url);
    }

    /**
     * True when any cart line is a prescription / scheduled product that needs a Drug License.
     * Decided from the database, never from client-supplied data.
     */
    private function cartNeedsLicense(array $cart): bool
    {
        $ids = collect($cart)
            ->filter(fn ($item) => is_array($item) && !empty($item['id']))
            ->pluck('id')
            ->all();

        if (empty($ids)) {
            return true; // nothing to relax: keep the strict rules
        }

        $products = Product::whereIn('id', $ids)->get();
        if ($products->isEmpty()) {
            return true;
        }

        return $products->contains(fn (Product $product) => $product->requiresLicense());
    }

    /**
     * Unit and per-unit MRP for a product on the public site.
     * Home-care items can be bought per Piece or as a Bulk pack at the same per-piece price;
     * everything else has no unit (null) and is priced at MRP.
     *
     * @return array{0: ?string, 1: float}
     */
    private function unitAndPrice(Product $product, ?string $requestedUnit): array
    {
        if ($product->product_type !== Product::TYPE_HOME_CARE) {
            return [null, (float) $product->mrp];
        }

        $unit = ($requestedUnit === 'Bulk' && $product->bulk_pack_qty) ? 'Bulk' : 'Piece';

        return [$unit, round((float) $product->mrp * $product->unitFactor($unit), 2)];
    }
}
