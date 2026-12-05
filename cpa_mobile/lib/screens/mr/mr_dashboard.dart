import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';
import '../../core/constants/theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../../models/order_model.dart';
import '../../providers/auth_provider.dart';
import '../../providers/cart_provider.dart';
import '../../providers/mr_provider.dart';
import '../../services/mr_service.dart';
import '../retailer/cart_screen.dart';
import '../retailer/catalog_screen.dart';

/// Lets the MR order for a store that is not in the list by simply typing its name.
Future<void> showManualStoreDialog(BuildContext context, {VoidCallback? onChosen}) async {
  final nameCtrl = TextEditingController();
  final phoneCtrl = TextEditingController();
  final formKey = GlobalKey<FormState>();
  final mr = context.read<MrProvider>();

  final ok = await showDialog<bool>(
    context: context,
    builder: (ctx) => AlertDialog(
      title: const Text('Order for any medical store'),
      content: Form(
        key: formKey,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextFormField(
              controller: nameCtrl,
              autofocus: true,
              textCapitalization: TextCapitalization.words,
              decoration: const InputDecoration(
                labelText: 'Medical store name *',
                prefixIcon: Icon(Icons.storefront_outlined),
              ),
              validator: (v) => (v == null || v.trim().isEmpty) ? 'Enter the store name' : null,
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: phoneCtrl,
              keyboardType: TextInputType.phone,
              decoration: const InputDecoration(
                labelText: 'Store phone (optional)',
                prefixIcon: Icon(Icons.phone_outlined),
              ),
            ),
          ],
        ),
      ),
      actions: [
        TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
        FilledButton(
          onPressed: () {
            if (formKey.currentState!.validate()) Navigator.pop(ctx, true);
          },
          child: const Text('Use this store'),
        ),
      ],
    ),
  );

  if (ok == true) {
    mr.selectStore(MrStore.manual(nameCtrl.text, phone: phoneCtrl.text));
    onChosen?.call();
  }
  nameCtrl.dispose();
  phoneCtrl.dispose();
}

/// Medical Representative home: pick an assigned store, browse the catalog and place
/// orders on that store's behalf, then follow the orders placed.
class MrDashboard extends StatefulWidget {
  const MrDashboard({super.key});

  @override
  State<MrDashboard> createState() => _MrDashboardState();
}

class _MrDashboardState extends State<MrDashboard> {
  int _currentIndex = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final mr = context.read<MrProvider>();
      mr.loadStores();
      mr.loadOrders();
    });
  }

  void _goToTab(int index) => setState(() => _currentIndex = index);

  Future<void> _confirmLogout() async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Sign Out'),
        content: const Text('Are you sure you want to log out?'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.red,
              minimumSize: const Size(100, 44),
            ),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Log Out'),
          ),
        ],
      ),
    );
    if (confirm == true && mounted) {
      context.read<CartProvider>().clear();
      context.read<MrProvider>().selectStore(null);
      await context.read<AuthProvider>().logout();
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final cart = context.watch<CartProvider>();
    final mr = context.watch<MrProvider>();

    const titles = ['Select Store', 'Catalog', 'Order Cart', 'My Orders'];

    return Scaffold(
      resizeToAvoidBottomInset: false,
      appBar: AppBar(
        title: Column(
          children: [
            Text(titles[_currentIndex]),
            Text(
              mr.selectedStore != null
                  ? 'For: ${mr.selectedStore!.displayName}'
                  : 'MR ${auth.user?.name ?? ''}',
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w400, color: Colors.white70),
            ),
          ],
        ),
        actions: [
          IconButton(
            tooltip: 'Sign Out',
            icon: const Icon(Icons.logout_rounded),
            onPressed: _confirmLogout,
          ),
        ],
      ),
      body: IndexedStack(
        index: _currentIndex,
        children: [
          _StoresTab(onStoreChosen: () => _goToTab(1)),
          const CatalogScreen(),
          const CartScreen(),
          const _MrOrdersTab(),
        ],
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _currentIndex,
        onDestinationSelected: _goToTab,
        destinations: [
          const NavigationDestination(
            icon: Icon(Icons.store_mall_directory_outlined),
            selectedIcon: Icon(Icons.store_mall_directory),
            label: 'Stores',
          ),
          const NavigationDestination(
            icon: Icon(Icons.storefront_outlined),
            selectedIcon: Icon(Icons.storefront),
            label: 'Catalog',
          ),
          NavigationDestination(
            icon: Badge(
              isLabelVisible: cart.itemCount > 0,
              label: Text('${cart.itemCount}'),
              child: const Icon(Icons.shopping_cart_outlined),
            ),
            selectedIcon: Badge(
              isLabelVisible: cart.itemCount > 0,
              label: Text('${cart.itemCount}'),
              child: const Icon(Icons.shopping_cart),
            ),
            label: 'Cart',
          ),
          const NavigationDestination(
            icon: Icon(Icons.receipt_long_outlined),
            selectedIcon: Icon(Icons.receipt_long),
            label: 'Orders',
          ),
        ],
      ),
    );
  }
}

class _StoresTab extends StatefulWidget {
  final VoidCallback onStoreChosen;
  const _StoresTab({required this.onStoreChosen});

  @override
  State<_StoresTab> createState() => _StoresTabState();
}

class _StoresTabState extends State<_StoresTab> {
  final _searchController = TextEditingController();

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final mr = context.watch<MrProvider>();

    return Column(
      children: [
        Container(
          decoration: const BoxDecoration(
            gradient: AppTheme.heroGradient,
            borderRadius: BorderRadius.vertical(bottom: Radius.circular(24)),
          ),
          padding: const EdgeInsets.fromLTRB(16, 4, 16, 18),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Pick a store or type any store name',
                style: TextStyle(color: Colors.white, fontSize: 15, fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: _searchController,
                onChanged: (v) => context.read<MrProvider>().loadStores(search: v),
                decoration: InputDecoration(
                  hintText: 'Search any medical store or phone',
                  prefixIcon: const Icon(Icons.search_rounded),
                  filled: true,
                  fillColor: Colors.white,
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(16),
                    borderSide: BorderSide.none,
                  ),
                  enabledBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(16),
                    borderSide: BorderSide.none,
                  ),
                ),
              ),
              const SizedBox(height: 10),
              OutlinedButton.icon(
                style: OutlinedButton.styleFrom(
                  foregroundColor: Colors.white,
                  side: const BorderSide(color: Colors.white70),
                  minimumSize: const Size(double.infinity, 44),
                ),
                icon: const Icon(Icons.edit_rounded, size: 18),
                label: const Text('Store not listed? Type its name'),
                onPressed: () => showManualStoreDialog(context, onChosen: widget.onStoreChosen),
              ),
            ],
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: () => context.read<MrProvider>().loadStores(),
            child: mr.isLoadingStores && mr.stores.isEmpty
                ? const Center(child: CircularProgressIndicator())
                : mr.stores.isEmpty
                    ? ListView(
                        children: const [
                          SizedBox(height: 80),
                          Icon(Icons.store_outlined, size: 64, color: Colors.grey),
                          SizedBox(height: 12),
                          Center(
                            child: Padding(
                              padding: EdgeInsets.symmetric(horizontal: 32),
                              child: Text(
                                'No stores found. Use "Store not listed? Type its name" to order for any medical store.',
                                textAlign: TextAlign.center,
                                style: TextStyle(color: AppTheme.mutedColor),
                              ),
                            ),
                          ),
                        ],
                      )
                    : ListView.builder(
                        padding: const EdgeInsets.all(14),
                        itemCount: mr.stores.length,
                        itemBuilder: (context, i) => _StoreTile(
                          store: mr.stores[i],
                          selected: mr.selectedStore?.id == mr.stores[i].id,
                          onTap: () {
                            context.read<MrProvider>().selectStore(mr.stores[i]);
                            widget.onStoreChosen();
                          },
                        ),
                      ),
          ),
        ),
      ],
    );
  }
}

class _StoreTile extends StatelessWidget {
  final MrStore store;
  final bool selected;
  final VoidCallback onTap;

  const _StoreTile({required this.store, required this.selected, required this.onTap});

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 180),
        margin: const EdgeInsets.only(bottom: 12),
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(18),
          border: Border.all(
            color: selected ? AppTheme.primaryColor : Colors.transparent,
            width: 2,
          ),
          boxShadow: AppTheme.softShadow,
        ),
        child: Row(
          children: [
            CircleAvatar(
              radius: 24,
              backgroundColor: AppTheme.primaryColor.withValues(alpha: 0.1),
              child: const Icon(Icons.store_rounded, color: AppTheme.primaryColor),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    store.displayName,
                    style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15),
                  ),
                  if (store.isMine)
                    const Text('Your store', style: TextStyle(color: AppTheme.successColor, fontSize: 11, fontWeight: FontWeight.w700)),
                  if (store.companyName != null && store.companyName!.isNotEmpty && store.name.isNotEmpty)
                    Text(store.name, style: const TextStyle(color: AppTheme.mutedColor, fontSize: 12)),
                  if (store.phone != null && store.phone!.isNotEmpty)
                    Padding(
                      padding: const EdgeInsets.only(top: 2),
                      child: Row(
                        children: [
                          const Icon(Icons.phone_rounded, size: 13, color: AppTheme.mutedColor),
                          const SizedBox(width: 4),
                          Text(store.phone!, style: const TextStyle(color: AppTheme.mutedColor, fontSize: 12)),
                        ],
                      ),
                    ),
                ],
              ),
            ),
            Icon(
              selected ? Icons.check_circle_rounded : Icons.chevron_right_rounded,
              color: selected ? AppTheme.successColor : AppTheme.mutedColor,
            ),
          ],
        ),
      ),
    );
  }
}

class _MrOrdersTab extends StatelessWidget {
  const _MrOrdersTab();

  Color _statusColor(String status) {
    switch (status.toLowerCase()) {
      case 'confirmed':
      case 'approved':
        return Colors.blue.shade700;
      case 'dispatched':
        return Colors.purple.shade700;
      case 'delivered':
      case 'completed':
        return AppTheme.successColor;
      case 'cancelled':
        return AppTheme.dangerColor;
      default:
        return Colors.orange.shade800;
    }
  }

  @override
  Widget build(BuildContext context) {
    final mr = context.watch<MrProvider>();

    return RefreshIndicator(
      onRefresh: () => context.read<MrProvider>().loadOrders(),
      child: mr.isLoadingOrders && mr.orders.isEmpty
          ? const Center(child: CircularProgressIndicator())
          : mr.orders.isEmpty
              ? ListView(
                  children: const [
                    SizedBox(height: 90),
                    Icon(Icons.receipt_long_outlined, size: 64, color: Colors.grey),
                    SizedBox(height: 12),
                    Center(
                      child: Text(
                        'Orders you place for your stores will appear here.',
                        style: TextStyle(color: AppTheme.mutedColor),
                      ),
                    ),
                  ],
                )
              : ListView.builder(
                  padding: const EdgeInsets.all(14),
                  itemCount: mr.orders.length,
                  itemBuilder: (context, i) => _orderCard(mr.orders[i]),
                ),
    );
  }

  Widget _orderCard(Order order) {
    final date = DateTime.tryParse(order.createdAt)?.toLocal();
    final dateText = date != null ? DateFormat('d MMM, h:mm a').format(date) : '';
    final color = _statusColor(order.status);

    return SoftCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Text('Order #${order.id}', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
              const Spacer(),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Text(
                  order.status,
                  style: TextStyle(color: color, fontSize: 12, fontWeight: FontWeight.w700),
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          Text(order.customerName, style: const TextStyle(fontWeight: FontWeight.w600)),
          const SizedBox(height: 4),
          Row(
            children: [
              Text(dateText, style: const TextStyle(color: AppTheme.mutedColor, fontSize: 12)),
              const Spacer(),
              Text(
                '${order.cart.length} item(s)  ·  ₹${order.total.toStringAsFixed(2)}',
                style: const TextStyle(fontWeight: FontWeight.w800, color: AppTheme.successColor),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
