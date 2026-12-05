import 'company_model.dart';

/// How a product is sold. Mirrors `products.product_type` on the server.
class ProductType {
  static const String rx = 'rx';
  static const String otc = 'otc';
  static const String homeCare = 'home_care';
}

class Product {
  final int id;
  final String name;
  final String composition;
  final String packing;
  final double mrp;
  final double ptr;
  final double pts;
  final int stockQty;
  final String? imageFullUrl;
  final Company? company;

  /// 'rx' (licensed retailers only), 'otc' (wellness) or 'home_care'.
  final String productType;

  /// Pieces in one bulk pack (home care items only). Null = sold by piece only.
  final int? bulkPackQty;

  Product({
    required this.id,
    required this.name,
    required this.composition,
    required this.packing,
    required this.mrp,
    required this.ptr,
    required this.pts,
    required this.stockQty,
    this.imageFullUrl,
    this.company,
    this.productType = ProductType.rx,
    this.bulkPackQty,
  });

  bool get isHomeCare => productType == ProductType.homeCare;
  bool get isOtc => productType == ProductType.otc;
  bool get isPrescription => productType == ProductType.rx;

  /// Units this product can be ordered in.
  /// Medicines / wellness: Box or Strip. Home care: Piece, plus Bulk when a bulk pack exists.
  List<String> get units {
    if (isHomeCare) {
      return (bulkPackQty != null && bulkPackQty! > 1) ? ['Piece', 'Bulk'] : ['Piece'];
    }
    return ['Box', 'Strip'];
  }

  String get defaultUnit => units.first;

  /// Base units (strips / pieces) contained in one ordered [unit].
  int unitFactor(String unit) {
    switch (unit) {
      case 'Box':
        return stripsPerBox;
      case 'Bulk':
        return (bulkPackQty != null && bulkPackQty! > 1) ? bulkPackQty! : 1;
      default:
        return 1;
    }
  }

  /// Trade price of one base unit (strip / piece). Falls back to MRP if no trade rate is set.
  double get basePrice => ptr > 0 ? ptr : mrp;

  /// Price of one ordered [unit].
  double priceFor(String unit) => basePrice * unitFactor(unit);

  /// Parse packing string (e.g., "1*10*10", "10x10", "10*10", "20x10", "1x10")
  /// to determine how many strips are in 1 box.
  int get stripsPerBox {
    if (packing.trim().isEmpty) return 1;

    final numbers = RegExp(r'\d+')
        .allMatches(packing)
        .map((m) => int.tryParse(m.group(0) ?? '') ?? 0)
        .where((n) => n > 0)
        .toList();

    if (numbers.isEmpty) return 1;

    // Standard Indian pharma packing e.g. "1*10*10" (1 outer, 10 strips/box, 10 tabs/strip)
    if (numbers.length >= 3 && numbers[0] == 1) {
      return numbers[1] > 0 ? numbers[1] : 10;
    }
    // "10*10" or "10x10" -> 10 strips per box
    if (numbers.length >= 2) {
      return numbers[0] > 0 ? numbers[0] : 10;
    }
    // "10's" or "10 Tab"
    if (numbers.length == 1 && numbers[0] > 1) {
      return numbers[0];
    }

    return 10;
  }

  /// Price per single strip
  double get stripPrice => basePrice;

  /// Price per full box (price * stripsPerBox)
  double get boxPrice => basePrice * stripsPerBox;

  factory Product.fromJson(Map<String, dynamic> json) {
    final type = json['product_type']?.toString();
    final bulk = json['bulk_pack_qty'] is int
        ? json['bulk_pack_qty'] as int
        : int.tryParse(json['bulk_pack_qty']?.toString() ?? '');

    return Product(
      id: json['id'] is int ? json['id'] : (int.tryParse(json['id']?.toString() ?? '0') ?? 0),
      name: json['name']?.toString() ?? '',
      composition: json['composition']?.toString() ?? '',
      packing: json['packing']?.toString() ?? '',
      mrp: double.tryParse(json['mrp']?.toString() ?? '0') ?? 0.0,
      ptr: double.tryParse(json['ptr']?.toString() ?? '0') ?? 0.0,
      pts: double.tryParse(json['pts']?.toString() ?? '0') ?? 0.0,
      stockQty: json['stock_qty'] is int ? json['stock_qty'] : (int.tryParse(json['stock_qty']?.toString() ?? '0') ?? 0),
      imageFullUrl: json['image_full_url']?.toString(),
      company: json['company'] != null && json['company'] is Map<String, dynamic>
          ? Company.fromJson(json['company'])
          : null,
      productType: (type == ProductType.otc || type == ProductType.homeCare) ? type! : ProductType.rx,
      bulkPackQty: bulk,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name': name,
      'composition': composition,
      'packing': packing,
      'mrp': mrp,
      'ptr': ptr,
      'pts': pts,
      'stock_qty': stockQty,
      'image_full_url': imageFullUrl,
      'company': company?.toJson(),
      'product_type': productType,
      'bulk_pack_qty': bulkPackQty,
    };
  }
}
