import 'product_model.dart';

class CartItem {
  final Product product;
  int quantity;

  /// 'Box' / 'Strip' for medicines & wellness, 'Piece' / 'Bulk' for home care.
  String unit;

  CartItem({
    required this.product,
    this.quantity = 1,
    String? unit,
  }) : unit = _validUnit(product, unit);

  /// Falls back to the product's default unit when [unit] is missing or not allowed.
  static String _validUnit(Product product, String? unit) {
    if (unit != null && product.units.contains(unit)) return unit;
    // Older saved carts stored Box/Strip for every product.
    if (product.isHomeCare && unit == 'Box' && product.units.contains('Bulk')) return 'Bulk';
    return product.defaultUnit;
  }

  int get factor => product.unitFactor(unit);
  double get unitPrice => product.priceFor(unit);
  double get totalPrice => unitPrice * quantity;

  factory CartItem.fromJson(Map<String, dynamic> json) {
    Product prod;
    if (json['product'] != null && json['product'] is Map<String, dynamic>) {
      prod = Product.fromJson(json['product'] as Map<String, dynamic>);
    } else {
      prod = Product(
        id: json['id'] is int ? json['id'] : (int.tryParse(json['id']?.toString() ?? '0') ?? 0),
        name: json['name']?.toString() ?? json['product_name']?.toString() ?? 'Medicine Item',
        composition: '',
        packing: json['packing']?.toString() ?? '',
        mrp: 0.0,
        ptr: double.tryParse(json['price']?.toString() ?? '0') ?? 0.0,
        pts: 0.0,
        stockQty: 999,
      );
    }

    return CartItem(
      product: prod,
      quantity: json['quantity'] is int
          ? json['quantity']
          : (int.tryParse(json['quantity']?.toString() ?? json['qty']?.toString() ?? '1') ?? 1),
      unit: json['unit']?.toString(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': product.id,
      'product_id': product.id,
      'name': product.name,
      'product_name': product.name,
      'packing': product.packing,
      'unit': unit,
      'factor': factor,
      'strips_per_box': product.stripsPerBox,
      'qty': quantity,
      'quantity': quantity,
      'price': unitPrice,
      'unit_price': unitPrice,
      'subtotal': totalPrice,
      'total': totalPrice,
      'product': product.toJson(),
    };
  }
}
