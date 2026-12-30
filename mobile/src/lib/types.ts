/** Shapes returned by the backend. See backend/app/Http/Present.php. */
type Two<K extends string> = { [P in `${K}_en` | `${K}_hi`]: string };
type TwoMaybe<K extends string> = { [P in `${K}_en` | `${K}_hi`]?: string | null };

export type Variant = { id: string; price_paise: number; mrp_paise: number; sellable: number } & Two<'label'>;
export type Product = { id: string; art: string | null; image: string | null; category: string; is_perishable: boolean; variants: Variant[] } & Two<'name'>;
export type ProductFull = Product & TwoMaybe<'description'> & {
  is_food: boolean; manufacturer: string | null; country_of_origin: string; shelf_life_days: number | null; certificate_no: string | null; low30: Record<string, number>; related: Product[];
};
export type Line = { product: Product; variant_id: string; qty: number; optional?: boolean };
export type Puja = { slug: string; art: string | null; is_solemn: boolean } & Two<'name'> & TwoMaybe<'description'>;
export type PujaCard = Puja & { from_paise: number; items_count: number };
export type Kit = { id: string; serves: number | null; mine: boolean; items: Line[] } & Two<'name'>;
export type PujaFull = Puja & { kit: Kit | null };
export type Zone = { id: number; delivery_fee_paise: number; min_order_paise: number; free_above_paise: number; paused_reason: string | null } & Two<'name'>;
export type Address = { id: string; label: string; contact_name: string; contact_phone: string; house: string; street_area: string; landmark: string; city: string; pincode: string; lat: number | null; lng: number | null; is_default: boolean; zone: Zone | null };
export type PanditMask = { id: string; name: string; area: string | null; verified: boolean };
export type PanditPublic = PanditMask & { photo: string | null; bio: string | null; experience_years: number; languages: string[]; pujas: Puja[]; zones: ({ id: number } & Two<'name'>)[] };
export type PanditSelf = PanditPublic & {
  display_name: string; title: string; code: string; code_changed: boolean; status: 'applied' | 'under_review' | 'verified' | 'suspended' | 'rejected'; status_reason: string | null; tier: 'silver' | 'gold' | 'platinum'; is_listed: boolean;
  kyc: { doc_type: string; status: string; reason: string | null }[]; has_pan: boolean; wallet: { pending: number; held: number; available: number };
};
export type User = { id: string; phone: string; name: string | null; language: 'hi' | 'en'; pandit: PanditSelf | null; deletion_requested: boolean };
export type Cart = { items: Line[]; puja: Puja | null; pandit: (PanditMask & { source: string }) | null; list: { code: string; title: string } | null; price_changes: { variant_id: string; old_paise: number; new_paise: number }[] };
export type Slot = { id: number; date: string; starts_at: string; ends_at: string; left: number; available: boolean; reason: string | null };
export type Problem = { code: string; variant_id?: string; sellable?: number; min_order_paise?: number } & Two<'message'>;
export type Preview = {
  mrp_total_paise: number; subtotal_paise: number; discount_paise: number; discount_capped: boolean; delivery_fee_paise: number; cod_fee_paise: number; points_paise: number; net_items_paise: number; total_paise: number;
  items_count: number; perishable: boolean; pandit: { name: string; area: string | null; verified: boolean; source: string } | null; discount_min_order_paise: number; free_above_paise: number | null; cod_allowed: boolean; cod_reason: string | null; cod_limit_paise: number; points_available: number | null; problems: Problem[];
};
export type OrderCard = { id: string; number: string; status: string; total_paise: number; puja: Puja | null; puja_at: string | null; slot_starts_at: string; slot_ends_at: string; items_count: number; arts: string[]; created_at: string; mode: string };
export type OrderItem = { id: number; art: string | null; qty: number; unit_price_paise: number; line_total_paise: number; status: 'ok' | 'substituted' | 'removed' } & Two<'name'> & TwoMaybe<'label'>;
export type PaymentInfo = { provider: string; key_id?: string; provider_order_id: string; amount_paise: number };
export type Order = OrderCard & {
  mrp_total_paise: number; subtotal_paise: number; discount_paise: number; delivery_fee_paise: number; cod_fee_paise: number; points_paise: number; refunded_paise: number; payment_method: 'online' | 'cod'; address: Address; items: OrderItem[];
  timeline: { status: string; at: string }[]; pandit: PanditMask | null; delivery_code: string | null; can_cancel: boolean; can_report: boolean; issues: { type: string; note: string | null; status: string; resolution: string | null; amount_paise: number }[];
  refunds: { amount_paise: number; status: 'processed' | 'pending' }[]; has_invoice: boolean; payment?: PaymentInfo | null;
};
export type QuoteItem = { id: number; raw_text: string | null; art: string | null; qty: number; unit_price_paise: number; availability: 'available' | 'substitute' | 'unavailable'; note: string | null } & Two<'name'> & TwoMaybe<'label'>;
export type Upload = {
  id: string; status: string; status_reason: string | null; puja: Puja | null; puja_at: string | null; note: string | null; pandit: PanditMask | null; due_at: string | null; created_at: string; files: number; quote_total_paise: number | null;
  file_urls?: string[]; quote?: { id: string; open: boolean; status: string; note: string | null; valid_until: string | null; items: QuoteItem[] } | null;
};
export type SharedList = { code: string; title: string; note: string | null; puja: Puja | null; puja_at: string | null; open: boolean; url: string; items: Line[]; pandit: PanditMask };
export type OwnList = Omit<SharedList, 'pandit'> & { id: string; views: number; orders: number; created_at: string };
export type Lead = { id: string; type: string; status: string; puja: Puja | null; preferred_at: string | null; area: string | null; pandit_response: 'accepted' | 'declined' | null; due_at: string | null; created_at: string; pandit?: PanditMask | null; customer?: string; note?: string | null };
export type Ticket = { id: string; number: string; category: string; subject: string; status: string; created_at: string; messages?: { from: 'user' | 'staff'; body: string; at: string }[] };
export type Notice = { id: string; type: string; target: string | null; read: boolean; at: string } & Two<'title'> & Two<'body'>;
export type Referral = { number: string; customer: string; area: string; area_hi: string; puja: Puja | null; value_paise: number; points: number; status: string; under_review: boolean; placed_at: string; source: string };
export type Wallet = { pending: number; held: number; available: number; lifetime_earned: number; lifetime_spent: number; benefit_year_paise: number; benefit_limit_paise: number; entries: { id: number; type: string; points: number; bucket: string; order: string | null; reason: string | null; at: string }[] };
export type Dashboard = { pandit: PanditSelf; orders_month: number; orders_90_days: number; rate_bp: number; next_tier: { tier: string; need: number; rate_bp: number } | null; new_bookings: number; expiring: { points: number; at: string } | null; recent: Referral[] };
export type Category = { slug: string; art: string | null; count: number } & Two<'name'>;
export type Shelf = Category & { products: Product[] };
export type Home = { banners: ({ id: number; art: string | null; target: string | null } & Two<'title'> & TwoMaybe<'body'>)[]; festivals: ({ date: string; puja: string | null } & Two<'name'>)[]; pujas: Puja[]; categories: Category[] };
export type Config = { min_version: string; test_mode: boolean; payment: { provider: string; key_id?: string }; zones: Zone[]; rules: Record<string, number>; company: Record<'legal_name' | 'address' | 'gstin' | 'fssai' | 'support_phone' | 'support_email' | 'grievance_officer', string | null> };
