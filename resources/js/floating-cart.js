/**
 * PanganLestari — Floating Cart Bar & Checkout Modal (Opsi A Tanpa Tabel `carts`)
 * MILIK STEVE ALBERTO (feat/fe-buyer-auth)
 *
 * Kontrak localStorage key: `pl_cart_v1`
 * Shape:
 * {
 *   store_id: number,
 *   store_name: string,
 *   store_address: string,
 *   items: [
 *     {
 *       product_id: number,
 *       name: string,
 *       unit: '250 gr' | '500 gr' | '1 kg',
 *       weight_kg_per_unit: number,
 *       original_price: number,
 *       discount_price: number,
 *       quantity: number,
 *       max_stock: number,
 *       photo_url: string | null,
 *     }
 *   ]
 * }
 */

export const CART_STORAGE_KEY = 'pl_cart_v1';
