import 'dart:async';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:cached_network_image/cached_network_image.dart';
import '../../models/product_model.dart';
import '../../providers/catalog_provider.dart';
import '../../providers/cart_provider.dart';
import '../../core/constants/theme.dart';
import '../../core/widgets/app_widgets.dart';

class CatalogScreen extends StatefulWidget {
  const CatalogScreen({super.key});

  @override
  State<CatalogScreen> createState() => _CatalogScreenState();
}

class _CatalogScreenState extends State<CatalogScreen> {
  final _searchController = TextEditingController();
  final _scrollController = ScrollController();
  Timer? _debounce;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      context.read<CatalogProvider>().init();
    });

    _scrollController.addListener(_onScroll);
  }

  @override
  void dispose() {
    _searchController.dispose();
    _scrollController.dispose();
    _debounce?.cancel();
    super.dispose();
  }

  void _onScroll() {
    if (_scrollController.position.pixels >= _scrollController.position.maxScrollExtent - 200) {
      context.read<CatalogProvider>().loadNextPage();
    }
  }

  void _onSearchChanged(String query) {
    if (_debounce?.isActive ?? false) _debounce!.cancel();
    _debounce = Timer(const Duration(milliseconds: 400), () {
      context.read<CatalogProvider>().setSearchQuery(query);
    });
  }

  @override
  Widget build(BuildContext context) {
    final catalog = context.watch<CatalogProvider>();
    final showFrequentSection = catalog.frequentProducts.isNotEmpty &&
        catalog.searchQuery.isEmpty &&
        catalog.selectedCompanyId == null &&
        catalog.selectedType == null;

    return Column(
      children: [
        // Search, category & brand header
        Container(
          decoration: const BoxDecoration(
            gradient: AppTheme.heroGradient,
            borderRadius: BorderRadius.vertical(bottom: Radius.circular(24)),
          ),
          padding: const EdgeInsets.fromLTRB(16, 4, 16, 16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              TextField(
                controller: _searchController,
                onChanged: _onSearchChanged,
                decoration: InputDecoration(
                  hintText: 'Search medicines, wellness, home care...',
                  hintStyle: TextStyle(fontSize: 14, color: Colors.grey.shade500),
                  prefixIcon: const Icon(Icons.search_rounded, size: 22),
                  suffixIcon: _searchController.text.isNotEmpty
                      ? IconButton(
                          icon: const Icon(Icons.clear, size: 20),
                          onPressed: () {
                            _searchController.clear();
                            catalog.setSearchQuery('');
                          },
                        )
                      : null,
                  filled: true,
                  fillColor: Colors.white,
                  contentPadding: const EdgeInsets.symmetric(vertical: 0, horizontal: 16),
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
              const SizedBox(height: 12),
              CategoryChips(
                selected: catalog.selectedType,
                onSelected: catalog.selectType,
              ),
              if (catalog.companies.isNotEmpty) ...[
                const SizedBox(height: 10),
                SizedBox(
                  height: 34,
                  child: ListView.separated(
                    scrollDirection: Axis.horizontal,
                    itemCount: catalog.companies.length + 1,
                    separatorBuilder: (_, __) => const SizedBox(width: 8),
                    itemBuilder: (context, index) {
                      final isAll = index == 0;
                      final company = isAll ? null : catalog.companies[index - 1];
                      final isSelected = isAll
                          ? catalog.selectedCompanyId == null
                          : catalog.selectedCompanyId == company!.id;
                      return GestureDetector(
                        onTap: () => catalog.selectCompany(isAll ? null : company!.id),
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 12),
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            color: isSelected ? AppTheme.accentColor : Colors.transparent,
                            borderRadius: BorderRadius.circular(18),
                            border: Border.all(
                              color: isSelected ? AppTheme.accentColor : Colors.white54,
                            ),
                          ),
                          child: Text(
                            isAll ? 'All Brands' : company!.name,
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ),
                      );
                    },
                  ),
                ),
              ],
            ],
          ),
        ),

        // Products List
        Expanded(
          child: RefreshIndicator(
            onRefresh: () async {
              await Future.wait([
                catalog.fetchFrequentProducts(),
                catalog.fetchProducts(resetPage: true),
              ]);
            },
            child: catalog.isLoading && catalog.products.isEmpty
                ? const Center(child: CircularProgressIndicator())
                : catalog.products.isEmpty
                    ? _buildEmptyState(catalog)
                    : ListView.builder(
                        controller: _scrollController,
                        physics: const AlwaysScrollableScrollPhysics(),
                        padding: const EdgeInsets.all(12),
                        itemCount: catalog.products.length +
                            (showFrequentSection ? 1 : 0) +
                            (catalog.hasMore ? 1 : 0),
                        itemBuilder: (context, index) {
                          // Frequently ordered carousel at top
                          if (showFrequentSection && index == 0) {
                            return _buildFrequentlyOrderedSection(context, catalog.frequentProducts);
                          }

                          final productIndex = showFrequentSection ? index - 1 : index;

                          if (productIndex == catalog.products.length) {
                            return const Padding(
                              padding: EdgeInsets.symmetric(vertical: 16),
                              child: Center(
                                child: SizedBox(
                                  width: 24,
                                  height: 24,
                                  child: CircularProgressIndicator(strokeWidth: 2.5),
                                ),
                              ),
                            );
                          }

                          final product = catalog.products[productIndex];
                          return _ProductCard(product: product);
                        },
                      ),
          ),
        ),
      ],
    );
  }

  /// Frequently ordered quick-reorder carousel
  Widget _buildFrequentlyOrderedSection(BuildContext context, List<Product> frequentProducts) {
    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      padding: const EdgeInsets.symmetric(vertical: 12),
      decoration: BoxDecoration(
        color: const Color(0xFFE8F0FE),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFBBDEFB)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14),
            child: Row(
              children: [
                const Icon(Icons.flash_on_rounded, color: Color(0xFF0D47A1), size: 20),
                const SizedBox(width: 6),
                const Text(
                  'Aapke Regular Items',
                  style: TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF0D47A1),
                  ),
                ),
                const Spacer(),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                  decoration: BoxDecoration(
                    color: const Color(0xFF0D47A1),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: const Text(
                    'Frequently Ordered',
                    style: TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.w600),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 10),
          SizedBox(
            height: 148,
            child: ListView.separated(
              padding: const EdgeInsets.symmetric(horizontal: 12),
              scrollDirection: Axis.horizontal,
              itemCount: frequentProducts.length,
              separatorBuilder: (_, __) => const SizedBox(width: 10),
              itemBuilder: (context, idx) {
                return _FrequentProductCard(product: frequentProducts[idx]);
              },
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildEmptyState(CatalogProvider catalog) {
    return Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.inventory_2_outlined, size: 70, color: Colors.grey.shade400),
            const SizedBox(height: 16),
            const Text(
              'No Products Found',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 8),
            Text(
              'Try adjusting your search query or brand filter.',
              textAlign: TextAlign.center,
              style: TextStyle(color: Colors.grey.shade600),
            ),
            const SizedBox(height: 16),
            OutlinedButton(
              onPressed: () {
                _searchController.clear();
                catalog.clearFilters();
              },
              child: const Text('Clear All Filters'),
            ),
          ],
        ),
      ),
    );
  }
}

/// Compact Card for Frequently Ordered Carousel
class _FrequentProductCard extends StatelessWidget {
  final Product product;
  const _FrequentProductCard({required this.product});

  @override
  Widget build(BuildContext context) {
    final cart = context.watch<CartProvider>();
    final isInCart = cart.items.containsKey(product.id);
    final cartItem = cart.items[product.id];

    return Container(
      width: 165,
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.05),
            blurRadius: 4,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                product.name,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
              ),
              const SizedBox(height: 2),
              Text(
                'Pack: ${product.packing.isNotEmpty ? product.packing : '10*10'}',
                style: TextStyle(fontSize: 10, color: Colors.blueGrey.shade700, fontWeight: FontWeight.w500),
              ),
              const SizedBox(height: 4),
              Text(
                '${product.units.first}: ₹${product.priceFor(product.units.first).toStringAsFixed(1)}',
                style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Color(0xFF2E7D32)),
              ),
              if (product.units.length > 1)
                Text(
                  '${product.units.last}: ₹${product.priceFor(product.units.last).toStringAsFixed(1)}',
                  style: TextStyle(fontSize: 10, color: Colors.grey.shade600),
                ),
            ],
          ),
          if (!isInCart)
            SizedBox(
              width: double.infinity,
              height: 28,
              child: ElevatedButton(
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF0D47A1),
                  padding: EdgeInsets.zero,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(6)),
                ),
                onPressed: () {
                  cart.addItem(product, unit: product.defaultUnit, quantity: 1);
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(
                      content: Text('${product.name} (1 ${product.defaultUnit}) added'),
                      duration: const Duration(milliseconds: 900),
                      behavior: SnackBarBehavior.floating,
                    ),
                  );
                },
                child: Text('Add ${product.defaultUnit}', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold)),
              ),
            )
          else
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                IconButton(
                  icon: const Icon(Icons.remove_circle, color: Color(0xFF0D47A1)),
                  iconSize: 20,
                  padding: EdgeInsets.zero,
                  constraints: const BoxConstraints(),
                  onPressed: () {
                    cart.updateQuantity(product.id, (cartItem?.quantity ?? 1) - 1);
                  },
                ),
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 6),
                  child: Text(
                    '${cartItem?.quantity ?? 0} ${cartItem?.unit ?? product.defaultUnit}',
                    style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 11),
                  ),
                ),
                IconButton(
                  icon: const Icon(Icons.add_circle, color: Color(0xFF0D47A1)),
                  iconSize: 20,
                  padding: EdgeInsets.zero,
                  constraints: const BoxConstraints(),
                  onPressed: () {
                    cart.updateQuantity(product.id, (cartItem?.quantity ?? 0) + 1);
                  },
                ),
              ],
            ),
        ],
      ),
    );
  }
}

class _ProductCard extends StatefulWidget {
  final Product product;

  const _ProductCard({required this.product});

  @override
  State<_ProductCard> createState() => _ProductCardState();
}

class _ProductCardState extends State<_ProductCard> {
  late String _selectedUnit = widget.product.defaultUnit;

  @override
  Widget build(BuildContext context) {
    final product = widget.product;
    final cart = context.watch<CartProvider>();
    final isInCart = cart.items.containsKey(product.id);
    final cartItem = cart.items[product.id];
    final activeUnit = isInCart ? (cartItem?.unit ?? _selectedUnit) : _selectedUnit;

    return SoftCard(
      padding: const EdgeInsets.all(14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Image with fallback
              ClipRRect(
                borderRadius: BorderRadius.circular(14),
                child: Container(
                  width: 78,
                  height: 78,
                  decoration: BoxDecoration(
                    gradient: LinearGradient(
                      colors: [Colors.blue.shade50, Colors.teal.shade50],
                      begin: Alignment.topLeft,
                      end: Alignment.bottomRight,
                    ),
                  ),
                  child: product.imageFullUrl != null && product.imageFullUrl!.isNotEmpty
                      ? CachedNetworkImage(
                          imageUrl: product.imageFullUrl!,
                          fit: BoxFit.cover,
                          placeholder: (context, url) => const Center(
                            child: SizedBox(
                              width: 20,
                              height: 20,
                              child: CircularProgressIndicator(strokeWidth: 2),
                            ),
                          ),
                          errorWidget: (context, url, error) => Icon(
                            product.isHomeCare ? Icons.cleaning_services_rounded : Icons.medication_rounded,
                            size: 34,
                            color: AppTheme.primaryColor.withValues(alpha: 0.5),
                          ),
                        )
                      : Icon(
                          product.isHomeCare ? Icons.cleaning_services_rounded : Icons.medication_rounded,
                          size: 34,
                          color: AppTheme.primaryColor.withValues(alpha: 0.5),
                        ),
                ),
              ),
              const SizedBox(width: 12),

              // Name, tags
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        SaleTypeBadge(product: product),
                        const Spacer(),
                        if (product.company?.name != null)
                          Flexible(
                            child: Text(
                              product.company!.name,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 11,
                                color: AppTheme.mutedColor,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ),
                      ],
                    ),
                    const SizedBox(height: 6),
                    Text(
                      product.name,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontWeight: FontWeight.w800,
                        fontSize: 15,
                        color: AppTheme.inkColor,
                        height: 1.2,
                      ),
                    ),
                    if (product.composition.isNotEmpty) ...[
                      const SizedBox(height: 3),
                      Text(
                        product.composition,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 12, color: AppTheme.mutedColor),
                      ),
                    ],
                    if (product.packing.isNotEmpty) ...[
                      const SizedBox(height: 3),
                      Text(
                        'Pack: ${product.packing}',
                        style: const TextStyle(fontSize: 11, color: AppTheme.mutedColor),
                      ),
                    ],
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          const Divider(height: 1, color: AppTheme.borderColor),
          const SizedBox(height: 12),

          // Unit selector + add / stepper
          Row(
            children: [
              Flexible(
                child: FittedBox(
                  fit: BoxFit.scaleDown,
                  alignment: Alignment.centerLeft,
                  child: UnitSelector(
                    product: product,
                    selected: activeUnit,
                    onChanged: (unit) {
                      setState(() => _selectedUnit = unit);
                      if (isInCart) {
                        cart.updateUnit(product.id, unit);
                      }
                    },
                  ),
                ),
              ),
              const SizedBox(width: 10),
              if (!isInCart)
                ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(
                    minimumSize: Size.zero,
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 11),
                    backgroundColor: AppTheme.primaryColor,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  onPressed: () {
                    context.read<CartProvider>().addItem(product, unit: _selectedUnit);
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text('${product.name} (1 $_selectedUnit) added to cart'),
                        duration: const Duration(milliseconds: 900),
                      ),
                    );
                  },
                  icon: const Icon(Icons.add_shopping_cart_rounded, size: 17),
                  label: const Text('Add', style: TextStyle(fontSize: 13)),
                )
              else
                Container(
                  decoration: BoxDecoration(
                    color: AppTheme.primaryColor.withValues(alpha: 0.08),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      IconButton(
                        icon: const Icon(Icons.remove_rounded, color: AppTheme.primaryColor),
                        iconSize: 20,
                        visualDensity: VisualDensity.compact,
                        onPressed: () {
                          cart.updateQuantity(product.id, (cartItem?.quantity ?? 1) - 1);
                        },
                      ),
                      Text(
                        '${cartItem?.quantity ?? 0}',
                        style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15),
                      ),
                      IconButton(
                        icon: const Icon(Icons.add_rounded, color: AppTheme.primaryColor),
                        iconSize: 20,
                        visualDensity: VisualDensity.compact,
                        onPressed: () {
                          cart.updateQuantity(product.id, (cartItem?.quantity ?? 0) + 1);
                        },
                      ),
                    ],
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }
}
