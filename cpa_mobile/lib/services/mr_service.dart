import 'package:dio/dio.dart';
import '../core/api/api_client.dart';
import '../core/constants/api_constants.dart';
import '../models/order_model.dart';
import 'order_service.dart';

/// A medical store assigned to the logged-in MR.
class MrStore {
  final int id;
  final String name;
  final String? companyName;
  final String? phone;
  final String? address;
  final String? dlNumber;
  final bool isMine;

  MrStore({
    required this.id,
    required this.name,
    this.companyName,
    this.phone,
    this.address,
    this.dlNumber,
    this.isMine = false,
  });

  /// A store the MR typed in by name (not an existing account): id is 0.
  factory MrStore.manual(String name, {String? phone}) =>
      MrStore(id: 0, name: name.trim(), phone: (phone != null && phone.trim().isNotEmpty) ? phone.trim() : null);

  bool get isManual => id == 0;

  /// Shop name if present, otherwise the owner's name.
  String get displayName =>
      (companyName != null && companyName!.trim().isNotEmpty) ? companyName! : name;

  factory MrStore.fromJson(Map<String, dynamic> json) {
    return MrStore(
      id: json['id'] is int ? json['id'] : (int.tryParse(json['id']?.toString() ?? '0') ?? 0),
      name: json['name']?.toString() ?? '',
      companyName: json['company_name']?.toString(),
      phone: json['phone']?.toString(),
      address: json['address']?.toString(),
      dlNumber: json['dl_number']?.toString(),
      isMine: json['is_mine'] == true,
    );
  }
}

class MrService {
  Future<List<MrStore>> getStores({String? search}) async {
    try {
      final response = await ApiClient.instance.get(
        ApiConstants.mrStores,
        queryParameters: {
          if (search != null && search.trim().isNotEmpty) 'search': search.trim(),
        },
      );
      if (response.data is List) {
        return (response.data as List)
            .whereType<Map>()
            .map((e) => MrStore.fromJson(Map<String, dynamic>.from(e)))
            .toList();
      }
      return [];
    } catch (_) {
      return [];
    }
  }

  Future<PaginatedOrders> getOrders({int page = 1}) async {
    try {
      final response = await ApiClient.instance.get(
        ApiConstants.mrOrders,
        queryParameters: {'page': page},
      );
      final data = response.data;
      if (data is Map<String, dynamic>) {
        final List<dynamic> list = data['data'] ?? [];
        final orders = list
            .map((item) => Order.fromJson(item as Map<String, dynamic>))
            .toList();
        return PaginatedOrders(
          orders: orders,
          currentPage: data['current_page'] is int ? data['current_page'] : 1,
          lastPage: data['last_page'] is int ? data['last_page'] : 1,
          total: data['total'] is int ? data['total'] : orders.length,
        );
      }
    } catch (_) {}
    return PaginatedOrders(orders: [], currentPage: 1, lastPage: 1, total: 0);
  }

  Future<CheckoutResult> placeOrder({
    required MrStore store,
    required List<Map<String, dynamic>> cart,
    String? notes,
  }) async {
    try {
      final payload = <String, dynamic>{
        if (store.isManual) ...{
          'store_name': store.name,
          if (store.phone != null) 'store_phone': store.phone,
        } else
          'retailer_id': store.id,
        'cart': cart,
      };
      if (notes != null && notes.trim().isNotEmpty) {
        payload['notes'] = notes.trim();
      }

      final response = await ApiClient.instance.post(ApiConstants.mrOrders, data: payload);
      if (response.statusCode == 200 || response.statusCode == 201) {
        return CheckoutResult(isSuccess: true);
      }
      return CheckoutResult(
        isSuccess: false,
        errorMessage: response.data is Map ? response.data['message']?.toString() : null,
      );
    } catch (e) {
      String msg = 'Failed to place order.';
      if (e is DioException && e.response?.data is Map) {
        final data = e.response!.data as Map;
        msg = data['message']?.toString() ?? msg;
      }
      return CheckoutResult(isSuccess: false, errorMessage: msg);
    }
  }
}
