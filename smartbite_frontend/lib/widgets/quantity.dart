/// An ingredient amount as text: pcs are whole numbers, kg and L have 3 decimals.
String quantityText(num quantity, Object? unit) => quantity.toStringAsFixed(unit == 'pcs' ? 0 : 3);

/// True for an amount like 2.5 pcs, which cannot be counted.
bool isHalfPiece(double quantity, Object? unit) => unit == 'pcs' && quantity % 1 != 0;
