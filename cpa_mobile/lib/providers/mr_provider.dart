import 'package:flutter/material.dart';
import '../services/mr_service.dart';
import '../services/order_service.dart';
import '../models/order_model.dart';

/// State for the Medical Representative: assigned stores, the store currently being
/// ordered for, and the MR's own order history.
class MrProvider with ChangeNotifier {
  final MrService _service;

  List<MrStore> _stores = [];
  List<Order> _orders = [];
  MrStore? _selectedStore;
  bool _isLoadingStores = false;
  bool _isLoadingOrders = false;
  String _storeSearch = '';

  MrProvider({MrService? service}) : _service = service ?? MrService();

  List<MrStore> get stores => _stores;
  List<Order> get orders => _orders;
  MrStore? get selectedStore => _selectedStore;
  bool get isLoadingStores => _isLoadingStores;
  bool get isLoadingOrders => _isLoadingOrders;
  String get storeSearch => _storeSearch;

  Future<void> loadStores({String? search}) async {
    if (search != null) _storeSearch = search;
    _isLoadingStores = true;
    notifyListeners();
    _stores = await _service.getStores(search: _storeSearch);
    // Drop the selection if the store is no longer assigned to this MR.
    if (_selectedStore != null && !_selectedStore!.isManual && !_stores.any((s) => s.id == _selectedStore!.id) && _storeSearch.isEmpty) {
      _selectedStore = null;
    }
    _isLoadingStores = false;
    notifyListeners();
  }

  Future<void> loadOrders() async {
    _isLoadingOrders = true;
    notifyListeners();
    final result = await _service.getOrders();
    _orders = result.orders;
    _isLoadingOrders = false;
    notifyListeners();
  }

  void selectStore(MrStore? store) {
    _selectedStore = store;
    notifyListeners();
  }

  Future<CheckoutResult> placeOrder({
    required List<Map<String, dynamic>> cart,
    String? notes,
  }) async {
    final store = _selectedStore;
    if (store == null) {
      return CheckoutResult(isSuccess: false, errorMessage: 'Please select a store first.');
    }
    final result = await _service.placeOrder(store: store, cart: cart, notes: notes);
    if (result.isSuccess) {
      loadOrders();
    }
    return result;
  }
}
