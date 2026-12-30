<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pandit_puja', function (Blueprint $t) {
            $t->foreignId('pandit_id')->constrained()->cascadeOnDelete();
            $t->foreignId('puja_id')->constrained()->cascadeOnDelete();
            $t->primary(['pandit_id', 'puja_id']);
        });

        Schema::create('pandit_zone', function (Blueprint $t) {
            $t->foreignId('pandit_id')->constrained()->cascadeOnDelete();
            $t->foreignId('zone_id')->constrained()->cascadeOnDelete();
            $t->primary(['pandit_id', 'zone_id']);
        });

        Schema::create('pandit_kyc_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pandit_id')->constrained()->cascadeOnDelete();
            $t->string('doc_type', 30);
            $t->string('file_path');
            $t->text('pan_encrypted')->nullable();
            $t->string('status', 20)->default('submitted');
            $t->string('reason')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('pandit_lists', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('pandit_id')->constrained()->cascadeOnDelete();
            $t->foreignId('puja_id')->nullable()->constrained()->nullOnDelete();
            $t->string('code', 12)->unique();
            $t->string('title');
            $t->string('note', 300)->nullable();
            $t->timestamp('puja_at')->nullable();
            $t->string('status', 20)->default('active');
            $t->unsignedInteger('views')->default(0);
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
        });

        Schema::create('pandit_list_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pandit_list_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->constrained('product_variants');
            $t->unsignedInteger('qty')->default(1);
            $t->unsignedInteger('sort')->default(0);
        });

        Schema::create('customer_pandit_links', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('pandit_id')->constrained()->cascadeOnDelete();
            $t->timestamp('last_used_at');
            $t->timestamps();
        });

        Schema::create('list_uploads', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('user_id')->constrained();
            $t->json('files');
            $t->string('file_hash', 64)->nullable()->index();
            $t->foreignId('puja_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('puja_at')->nullable();
            $t->foreignId('pandit_id')->nullable()->constrained()->nullOnDelete();
            $t->string('note', 500)->nullable();
            $t->string('status', 20)->default('submitted')->index();
            $t->string('status_reason')->nullable();
            $t->foreignId('assigned_to')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamp('sla_due_at')->nullable();
            $t->timestamps();
        });

        Schema::create('quotes', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('list_upload_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('version')->default(1);
            $t->string('status', 20)->default('draft');
            $t->string('note', 500)->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('valid_until')->nullable();
            $t->timestamps();
        });

        Schema::create('quote_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('quote_id')->constrained()->cascadeOnDelete();
            $t->string('raw_text')->nullable();
            $t->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $t->unsignedInteger('qty')->default(1);
            $t->bigInteger('unit_price_paise')->default(0);
            $t->string('availability', 20)->default('available'); // available, substitute, unavailable
            $t->string('note')->nullable();
            $t->unsignedInteger('sort')->default(0);
        });

        Schema::create('carts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('mode', 10)->default('customer'); // customer or pandit: two separate carts
            $t->foreignId('pandit_id')->nullable()->constrained()->nullOnDelete();
            $t->string('pandit_source', 20)->nullable(); // typed, list, remembered
            $t->boolean('pandit_removed')->default(false);
            $t->foreignId('source_list_id')->nullable()->constrained('pandit_lists')->nullOnDelete();
            $t->foreignId('puja_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->unique(['user_id', 'mode']);
        });

        Schema::create('cart_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->constrained('product_variants');
            $t->unsignedInteger('qty');
            $t->bigInteger('seen_price_paise')->nullable();
            $t->timestamps();
            $t->unique(['cart_id', 'variant_id']);
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->string('public_no', 20)->unique();
            $t->foreignId('user_id')->constrained();
            $t->string('mode', 10)->default('customer');
            $t->json('address_snapshot');
            $t->foreignId('address_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('zone_id')->constrained();
            $t->foreignId('puja_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('puja_at')->nullable();
            $t->string('slot_date', 10);
            $t->foreignId('slot_template_id')->constrained();
            $t->timestamp('slot_starts_at');
            $t->timestamp('slot_ends_at');
            $t->string('status', 30)->index();
            $t->bigInteger('mrp_total_paise');
            $t->bigInteger('subtotal_paise');
            $t->bigInteger('discount_paise')->default(0);
            $t->bigInteger('delivery_fee_paise')->default(0);
            $t->bigInteger('cod_fee_paise')->default(0);
            $t->bigInteger('points_paise')->default(0);
            $t->bigInteger('total_paise');
            $t->bigInteger('refunded_paise')->default(0);
            $t->string('payment_method', 20);
            $t->string('source', 20)->default('shop');
            $t->foreignId('quote_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('rule_version_id')->constrained();
            $t->string('idempotency_key', 80);
            $t->timestamp('placed_at')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->foreignId('packer_id')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamps();
            $t->unique(['user_id', 'idempotency_key']);
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $t->string('name_en');
            $t->string('name_hi');
            $t->string('label_en')->nullable();
            $t->string('label_hi')->nullable();
            $t->string('art', 40)->nullable();
            $t->string('hsn_code', 10)->nullable();
            $t->unsignedInteger('gst_rate_bp')->default(0);
            $t->unsignedInteger('qty');
            $t->bigInteger('mrp_paise');
            $t->bigInteger('unit_price_paise');
            $t->bigInteger('discount_paise')->default(0);
            $t->bigInteger('line_total_paise');
            $t->unsignedInteger('points_rate_bp')->default(0);
            $t->string('status', 20)->default('ok'); // ok, substituted, removed
            $t->boolean('is_perishable')->default(false);
            $t->boolean('is_food')->default(false);
        });

        Schema::create('order_status_history', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('from', 30)->nullable();
            $t->string('to', 30);
            $t->string('actor_type', 20)->default('system');
            $t->unsignedBigInteger('actor_id')->nullable();
            $t->string('reason')->nullable();
            $t->timestamp('created_at');
        });

        Schema::create('order_issues', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20);
            $t->json('item_ids')->nullable();
            $t->string('note', 500)->nullable();
            $t->json('photos')->nullable();
            $t->string('status', 20)->default('open');
            $t->string('resolution', 30)->nullable();
            $t->bigInteger('amount_paise')->default(0);
            $t->timestamp('resolved_at')->nullable();
            $t->timestamps();
        });

        Schema::create('order_attributions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('pandit_id')->constrained();
            $t->string('source', 20);
            $t->foreignId('pandit_list_id')->nullable()->constrained()->nullOnDelete();
            $t->bigInteger('discount_paise')->default(0);
            $t->unsignedInteger('points')->default(0);
            $t->json('flags')->nullable();
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained();
            $t->string('provider', 20);
            $t->string('provider_order_id')->nullable()->index();
            $t->string('provider_payment_id')->nullable()->unique();
            $t->string('method', 20)->nullable();
            $t->bigInteger('amount_paise');
            $t->string('status', 20)->default('created');
            $t->json('raw')->nullable();
            $t->timestamps();
        });

        Schema::create('refunds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained();
            $t->foreignId('payment_id')->nullable()->constrained();
            $t->bigInteger('amount_paise');
            $t->string('reason');
            $t->string('provider_refund_id')->nullable();
            $t->string('upi_id')->nullable();
            $t->string('status', 20)->default('pending'); // needs_approval, pending, processed, failed
            $t->foreignId('initiated_by')->nullable()->constrained('admins')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('webhook_events', function (Blueprint $t) {
            $t->id();
            $t->string('provider', 20);
            $t->string('event_id');
            $t->string('type', 60);
            $t->json('payload');
            $t->string('status', 20)->default('received');
            $t->timestamp('processed_at')->nullable();
            $t->timestamps();
            $t->unique(['provider', 'event_id']);
        });

        // Gap-free per financial year: the number is taken under a row lock.
        Schema::create('document_sequences', function (Blueprint $t) {
            $t->string('name', 30)->primary();
            $t->unsignedBigInteger('last')->default(0);
        });

        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->unique();
            $t->string('type', 20)->default('invoice'); // invoice, credit_note
            $t->foreignId('order_id')->constrained();
            $t->foreignId('refund_id')->nullable()->constrained();
            $t->json('totals');
            $t->bigInteger('amount_paise');
            $t->timestamps();
        });

        Schema::create('deliveries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('rider_id')->nullable()->constrained('admins')->nullOnDelete();
            $t->string('status', 20)->default('unassigned');
            $t->text('otp_encrypted')->nullable();
            $t->unsignedTinyInteger('otp_attempts')->default(0);
            $t->unsignedInteger('attempts')->default(0);
            $t->string('proof_photo')->nullable();
            $t->bigInteger('cod_collected_paise')->default(0);
            $t->string('collection_method', 20)->nullable();
            $t->string('failure_reason')->nullable();
            $t->foreignId('cod_settlement_id')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->timestamps();
        });

        Schema::create('cod_settlements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('rider_id')->constrained('admins');
            $t->date('date');
            $t->bigInteger('expected_paise');
            $t->bigInteger('received_paise');
            $t->bigInteger('variance_paise');
            $t->string('note')->nullable();
            $t->foreignId('settled_by')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->decimal('multiplier', 4, 2)->default(2);
            $t->timestamp('starts_at');
            $t->timestamp('ends_at');
            $t->unsignedInteger('budget_points');
            $t->unsignedInteger('used_points')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('point_wallets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pandit_id')->unique()->constrained()->cascadeOnDelete();
            $t->bigInteger('pending')->default(0);
            $t->bigInteger('held')->default(0);
            $t->bigInteger('available')->default(0);
            $t->bigInteger('lifetime_earned')->default(0);
            $t->bigInteger('lifetime_spent')->default(0);
            $t->timestamps();
        });

        // Append-only. Corrections are new rows, never edits.
        Schema::create('point_ledger', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pandit_id')->constrained();
            $t->string('entry_type', 30);
            $t->bigInteger('points');
            $t->string('bucket', 12); // pending, held, available
            $t->foreignId('order_id')->nullable()->constrained();
            $t->string('idempotency_key', 120)->unique();
            $t->string('reason')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamp('created_at');
            $t->index(['pandit_id', 'created_at']);
        });

        // Spendable lots, used oldest first. This is working data; the ledger is the record.
        Schema::create('point_credits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pandit_id')->constrained();
            $t->foreignId('order_id')->nullable()->constrained();
            $t->bigInteger('remaining');
            $t->timestamp('expires_at');
            $t->timestamps();
            $t->index(['pandit_id', 'expires_at']);
        });

        Schema::create('point_adjustments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pandit_id')->constrained();
            $t->bigInteger('points');
            $t->string('reason');
            $t->string('status', 20)->default('requested');
            $t->foreignId('requested_by')->constrained('admins');
            $t->foreignId('approved_by')->nullable()->constrained('admins');
            $t->timestamps();
        });

        Schema::create('leads', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->string('type', 20); // lagn, dosh, kundali, booking, callback, expansion
            $t->foreignId('user_id')->constrained();
            $t->foreignId('puja_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('pandit_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('preferred_at')->nullable();
            $t->string('area')->nullable();
            $t->text('details')->nullable(); // encrypted: may hold birth details
            $t->string('status', 20)->default('new')->index();
            $t->string('pandit_response', 20)->nullable();
            $t->string('outcome', 500)->nullable();
            $t->foreignId('assigned_to')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamp('sla_due_at')->nullable();
            $t->timestamps();
        });

        Schema::create('tickets', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->string('number', 20)->unique();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->string('category', 30);
            $t->string('subject');
            $t->string('status', 20)->default('open')->index();
            $t->foreignId('assigned_to')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamp('acknowledged_at')->nullable();
            $t->timestamp('resolved_at')->nullable();
            $t->timestamps();
        });

        Schema::create('ticket_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $t->string('author', 10); // user, staff
            $t->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $t->text('body');
            $t->timestamps();
        });

        Schema::create('app_notifications', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type', 40);
            $t->string('title_en');
            $t->string('title_hi');
            $t->string('body_en', 400);
            $t->string('body_hi', 400);
            $t->string('target')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });

        Schema::create('message_log', function (Blueprint $t) {
            $t->id();
            $t->string('channel', 20);
            $t->string('template', 60);
            $t->string('recipient_masked', 30);
            $t->string('status', 20);
            $t->timestamps();
        });

        // The database itself refuses changes to the money and history records.
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared("CREATE OR REPLACE FUNCTION refuse_change() RETURNS trigger AS \$\$ BEGIN RAISE EXCEPTION '% is append-only', TG_TABLE_NAME; END; \$\$ LANGUAGE plpgsql;");
            foreach (['point_ledger', 'order_status_history'] as $table) {
                DB::unprepared("CREATE TRIGGER {$table}_append_only BEFORE UPDATE OR DELETE ON {$table} FOR EACH ROW EXECUTE FUNCTION refuse_change();");
            }
        }
        if (DB::getDriverName() === 'sqlite') {
            foreach (['point_ledger', 'order_status_history'] as $table) {
                foreach (['UPDATE', 'DELETE'] as $op) {
                    DB::unprepared("CREATE TRIGGER {$table}_no_{$op} BEFORE {$op} ON {$table} BEGIN SELECT RAISE(ABORT, '{$table} is append-only'); END;");
                }
            }
        }
    }

    public function down(): void
    {
        foreach (['message_log', 'app_notifications', 'ticket_messages', 'tickets', 'leads', 'point_adjustments', 'point_credits', 'point_ledger', 'point_wallets', 'campaigns', 'cod_settlements', 'deliveries', 'invoices', 'document_sequences', 'webhook_events', 'refunds', 'payments', 'order_attributions', 'order_issues', 'order_status_history', 'order_items', 'orders', 'cart_items', 'carts', 'quote_items', 'quotes', 'list_uploads', 'customer_pandit_links', 'pandit_list_items', 'pandit_lists', 'pandit_kyc_documents', 'pandit_zone', 'pandit_puja'] as $x) {
            Schema::dropIfExists($x);
        }
    }
};
