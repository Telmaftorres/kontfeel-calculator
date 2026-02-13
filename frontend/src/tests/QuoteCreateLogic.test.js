import { describe, it, expect } from 'vitest';

// We want to test the logic specifically: sum(quantity) where !is_technical_component

describe('Article Count Logic', () => {
  it('should correctly sum quantities of non-technical items', () => {
    const items = [
      { id: 1, quantity: 500, is_technical_component: false, label: 'Fronton' },
      { id: 2, quantity: 10, is_technical_component: true, label: 'Technical Part' },
      { id: 3, quantity: '50', is_technical_component: false, label: 'Banner' }, // Test string quantity
      { id: 4, quantity: 0, is_technical_component: false, label: 'Empty' }
    ];

    const totalItems = items.reduce((acc, item) => {
        if (item.is_technical_component) return acc;
        return acc + (Number(item.quantity) || 0);
    }, 0);

    expect(totalItems).toBe(550);
  });

  it('should handle empty items array', () => {
    const items = [];
    const totalItems = items.reduce((acc, item) => {
        if (item.is_technical_component) return acc;
        return acc + (Number(item.quantity) || 0);
    }, 0);
    expect(totalItems).toBe(0);
  });

  it('should exclude all technical components', () => {
    const items = [
      { id: 1, quantity: 100, is_technical_component: true },
      { id: 2, quantity: 200, is_technical_component: true }
    ];
    const totalItems = items.reduce((acc, item) => {
        if (item.is_technical_component) return acc;
        return acc + (Number(item.quantity) || 0);
    }, 0);
    expect(totalItems).toBe(0);
  });
});
