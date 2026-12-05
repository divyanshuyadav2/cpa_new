import 'package:flutter_test/flutter_test.dart';
import 'package:cpa_mobile/models/product_model.dart';
import 'package:cpa_mobile/models/cart_item_model.dart';
import 'package:cpa_mobile/services/mr_service.dart';

Product _product({
  String type = ProductType.rx,
  String packing = '1*10*10',
  double ptr = 80,
  double mrp = 120,
  int? bulk,
}) {
  return Product(
    id: 1,
    name: 'Test',
    composition: '',
    packing: packing,
    mrp: mrp,
    ptr: ptr,
    pts: 0,
    stockQty: 10,
    productType: type,
    bulkPackQty: bulk,
  );
}

void main() {
  group('Product units & pricing', () {
    test('medicines are ordered in Box or Strip', () {
      final p = _product();
      expect(p.units, ['Box', 'Strip']);
      expect(p.defaultUnit, 'Box');
      expect(p.priceFor('Strip'), 80);
      expect(p.priceFor('Box'), 800); // 10 strips x 80
    });

    test('home care is ordered in Piece, plus Bulk when a bulk pack exists', () {
      expect(_product(type: ProductType.homeCare).units, ['Piece']);

      final p = _product(type: ProductType.homeCare, packing: '500ml', ptr: 50, bulk: 12);
      expect(p.units, ['Piece', 'Bulk']);
      expect(p.defaultUnit, 'Piece');
      expect(p.priceFor('Piece'), 50);
      expect(p.priceFor('Bulk'), 600); // same per-piece price x 12
    });

    test('falls back to MRP when no trade rate is set', () {
      final p = _product(ptr: 0, mrp: 30, packing: '1');
      expect(p.basePrice, 30);
    });

    test('product_type and bulk_pack_qty are parsed, unknown types default to Rx', () {
      final home = Product.fromJson({'id': 1, 'name': 'x', 'product_type': 'home_care', 'bulk_pack_qty': '6'});
      expect(home.isHomeCare, isTrue);
      expect(home.bulkPackQty, 6);

      final weird = Product.fromJson({'id': 2, 'name': 'y', 'product_type': 'banana'});
      expect(weird.isPrescription, isTrue);

      final missing = Product.fromJson({'id': 3, 'name': 'z'});
      expect(missing.productType, ProductType.rx);
    });
  });

  group('CartItem units', () {
    test('uses the product default unit when none given', () {
      expect(CartItem(product: _product()).unit, 'Box');
      expect(CartItem(product: _product(type: ProductType.homeCare)).unit, 'Piece');
    });

    test('rejects a unit the product does not support', () {
      final item = CartItem(product: _product(type: ProductType.homeCare), unit: 'Strip');
      expect(item.unit, 'Piece');
    });

    test('old saved carts with Box on a home care bulk item map to Bulk', () {
      final p = _product(type: ProductType.homeCare, ptr: 10, bulk: 6, packing: '1');
      expect(CartItem(product: p, unit: 'Box').unit, 'Bulk');
    });

    test('totals follow the selected unit', () {
      final p = _product(type: ProductType.homeCare, ptr: 50, bulk: 12, packing: '500ml');
      final bulk = CartItem(product: p, quantity: 2, unit: 'Bulk');
      expect(bulk.unitPrice, 600);
      expect(bulk.totalPrice, 1200);
      expect(bulk.toJson()['unit'], 'Bulk');
      expect(bulk.toJson()['factor'], 12);
    });

    test('round-trips through json', () {
      final p = _product(type: ProductType.homeCare, ptr: 50, bulk: 12, packing: '500ml');
      final back = CartItem.fromJson(CartItem(product: p, quantity: 3, unit: 'Bulk').toJson());
      expect(back.unit, 'Bulk');
      expect(back.quantity, 3);
      expect(back.product.bulkPackQty, 12);
    });
  });

  group('MrStore', () {
    test('displayName prefers the shop name', () {
      final a = MrStore.fromJson({'id': '5', 'name': 'Ramesh', 'company_name': 'Sharma Medical'});
      expect(a.id, 5);
      expect(a.displayName, 'Sharma Medical');

      final b = MrStore.fromJson({'id': 6, 'name': 'Suresh', 'company_name': ''});
      expect(b.displayName, 'Suresh');
    });

    test('typed store is manual and keeps the name and phone', () {
      final m = MrStore.manual('  Gupta Medical Hall ', phone: ' 9811122233 ');
      expect(m.isManual, isTrue);
      expect(m.displayName, 'Gupta Medical Hall');
      expect(m.phone, '9811122233');
      expect(MrStore.manual('X', phone: '  ').phone, isNull);
      expect(MrStore.fromJson({'id': 3, 'name': 'A'}).isManual, isFalse);
    });
  });
}
