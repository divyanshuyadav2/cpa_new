import 'package:flutter/material.dart';
import '../../models/product_model.dart';
import '../constants/theme.dart';

/// Small pill telling the customer how a product can be bought.
class SaleTypeBadge extends StatelessWidget {
  final Product product;
  const SaleTypeBadge({super.key, required this.product});

  @override
  Widget build(BuildContext context) {
    final String label;
    final IconData icon;
    final Color color;

    if (product.isHomeCare) {
      label = 'Home Care';
      icon = Icons.cleaning_services_rounded;
      color = AppTheme.accentColor;
    } else if (product.isOtc) {
      label = 'Wellness';
      icon = Icons.favorite_rounded;
      color = AppTheme.successColor;
    } else {
      label = 'Rx';
      icon = Icons.local_pharmacy_rounded;
      color = AppTheme.dangerColor;
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.10),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 12, color: color),
          const SizedBox(width: 4),
          Text(
            label,
            style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: color),
          ),
        ],
      ),
    );
  }
}

/// Segmented selector for the units a product can be ordered in
/// (Box / Strip for medicines, Piece / Bulk for home care).
class UnitSelector extends StatelessWidget {
  final Product product;
  final String selected;
  final ValueChanged<String> onChanged;

  const UnitSelector({
    super.key,
    required this.product,
    required this.selected,
    required this.onChanged,
  });

  String _label(String unit) {
    final price = product.priceFor(unit).toStringAsFixed(product.priceFor(unit) % 1 == 0 ? 0 : 1);
    switch (unit) {
      case 'Box':
        return 'Box ₹$price';
      case 'Strip':
        return 'Strip ₹$price';
      case 'Bulk':
        return 'Bulk x${product.bulkPackQty} ₹$price';
      default:
        return 'Piece ₹$price';
    }
  }

  @override
  Widget build(BuildContext context) {
    final units = product.units;

    return Container(
      padding: const EdgeInsets.all(3),
      decoration: BoxDecoration(
        color: AppTheme.backgroundColor,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppTheme.borderColor),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          for (final unit in units)
            GestureDetector(
              onTap: () => onChanged(unit),
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 180),
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
                decoration: BoxDecoration(
                  color: unit == selected ? AppTheme.primaryColor : Colors.transparent,
                  borderRadius: BorderRadius.circular(9),
                ),
                child: Text(
                  _label(unit),
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: unit == selected ? Colors.white : AppTheme.inkColor,
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }
}

/// Horizontal "shop by" chips: All / Medicines / Wellness / Home Care.
class CategoryChips extends StatelessWidget {
  final String? selected; // null = all
  final ValueChanged<String?> onSelected;

  const CategoryChips({super.key, required this.selected, required this.onSelected});

  static const _items = <(String?, String, IconData)>[
    (null, 'All', Icons.apps_rounded),
    (ProductType.rx, 'Medicines', Icons.medication_rounded),
    (ProductType.otc, 'Wellness', Icons.favorite_rounded),
    (ProductType.homeCare, 'Home Care', Icons.cleaning_services_rounded),
  ];

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      height: 40,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        itemCount: _items.length,
        separatorBuilder: (_, __) => const SizedBox(width: 8),
        itemBuilder: (context, i) {
          final (value, label, icon) = _items[i];
          final isSelected = selected == value;
          return GestureDetector(
            onTap: () => onSelected(value),
            child: AnimatedContainer(
              duration: const Duration(milliseconds: 180),
              padding: const EdgeInsets.symmetric(horizontal: 14),
              decoration: BoxDecoration(
                color: isSelected ? Colors.white : Colors.white.withValues(alpha: 0.14),
                borderRadius: BorderRadius.circular(22),
              ),
              child: Row(
                children: [
                  Icon(icon, size: 16, color: isSelected ? AppTheme.primaryColor : Colors.white),
                  const SizedBox(width: 6),
                  Text(
                    label,
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w700,
                      color: isSelected ? AppTheme.primaryColor : Colors.white,
                    ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }
}

/// Rounded white card with the soft shadow used across the redesigned screens.
class SoftCard extends StatelessWidget {
  final Widget child;
  final EdgeInsetsGeometry padding;
  final EdgeInsetsGeometry margin;

  const SoftCard({
    super.key,
    required this.child,
    this.padding = const EdgeInsets.all(14),
    this.margin = const EdgeInsets.only(bottom: 12),
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: margin,
      padding: padding,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        boxShadow: AppTheme.softShadow,
      ),
      child: child,
    );
  }
}
