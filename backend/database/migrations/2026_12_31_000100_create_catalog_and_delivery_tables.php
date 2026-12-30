<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('name_en');
            $t->string('name_hi');
            $t->string('slug')->unique();
            $t->string('art', 40)->nullable();
            // Basis points (500 = 5%). Null means "use the general rule"; 0 switches it off.
            $t->unsignedInteger('discount_rate_bp')->nullable();
            $t->unsignedInteger('points_rate_bp')->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('category_id')->constrained();
            $t->string('name_en');
            $t->string('name_hi');
            $t->json('synonyms')->nullable();
            $t->text('description_en')->nullable();
            $t->text('description_hi')->nullable();
            $t->text('search_text')->nullable();
            $t->string('art', 40)->nullable();
            $t->string('image_path')->nullable();
            $t->string('hsn_code', 10)->nullable();
            $t->unsignedInteger('gst_rate_bp')->default(0);
            $t->boolean('is_perishable')->default(false);
            $t->boolean('is_food')->default(false);
            $t->boolean('discountable')->default(true);
            $t->unsignedInteger('shelf_life_days')->nullable();
            $t->string('manufacturer')->nullable();
            $t->string('country_of_origin')->default('India');
            $t->string('certificate_no')->nullable();
            $t->boolean('is_active')->default(true);
            $t->softDeletes();
            $t->timestamps();
        });

        Schema::create('product_variants', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('sku')->unique();
            $t->string('label_en');
            $t->string('label_hi');
            $t->bigInteger('mrp_paise');
            $t->bigInteger('price_paise');
            $t->unsignedInteger('weight_g')->nullable();
            $t->unsignedInteger('max_per_order')->default(20);
            $t->boolean('is_active')->default(true);
            $t->softDeletes();
            $t->timestamps();
        });

        Schema::create('price_history', function (Blueprint $t) {
            $t->id();
            $t->foreignId('variant_id')->constrained('product_variants')->cascadeOnDelete();
            $t->bigInteger('mrp_paise');
            $t->bigInteger('price_paise');
            $t->timestamp('effective_from');
            $t->index(['variant_id', 'effective_from']);
        });

        Schema::create('pujas', function (Blueprint $t) {
            $t->id();
            $t->string('name_en');
            $t->string('name_hi');
            $t->string('slug')->unique();
            $t->text('description_en')->nullable();
            $t->text('description_hi')->nullable();
            $t->string('art', 40)->nullable();
            $t->boolean('is_solemn')->default(false); // Shradh, Pind Daan: no festive or marketing tone
            $t->unsignedInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('pandits', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('user_id')->unique()->constrained();
            $t->string('display_name');
            $t->string('title', 40)->default('Pandit');
            $t->text('bio')->nullable();
            $t->string('photo_path')->nullable();
            $t->unsignedInteger('experience_years')->default(0);
            $t->json('languages')->nullable();
            $t->string('area')->nullable();
            $t->string('status', 20)->default('applied')->index();
            $t->string('status_reason')->nullable();
            $t->string('tier', 20)->default('silver');
            $t->string('code', 12)->unique();
            $t->boolean('code_changed')->default(false);
            $t->boolean('is_listed')->default(true);
            $t->timestamp('verified_at')->nullable();
            $t->timestamps();
        });

        Schema::create('kit_templates', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('puja_id')->constrained()->cascadeOnDelete();
            $t->foreignId('pandit_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('name_en');
            $t->string('name_hi');
            $t->unsignedInteger('serves')->nullable();
            $t->boolean('is_default')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('kit_template_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kit_template_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->constrained('product_variants');
            $t->unsignedInteger('default_qty')->default(1);
            $t->boolean('is_optional')->default(false);
            $t->unsignedInteger('sort')->default(0);
        });

        Schema::create('cities', function (Blueprint $t) {
            $t->id();
            $t->string('name_en');
            $t->string('name_hi');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('zones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('city_id')->constrained();
            $t->string('name_en');
            $t->string('name_hi');
            $t->json('polygon')->nullable(); // [[lat, lng], ...]
            $t->json('pincodes')->nullable();
            $t->bigInteger('delivery_fee_paise')->default(4000);
            $t->bigInteger('min_order_paise')->default(19900);
            $t->bigInteger('free_above_paise')->default(79900);
            $t->boolean('is_active')->default(true);
            $t->string('paused_reason')->nullable();
            $t->timestamps();
        });

        Schema::create('addresses', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('label', 40)->default('Home');
            $t->string('contact_name');
            $t->string('contact_phone', 20);
            $t->string('house');
            $t->string('street_area');
            $t->string('landmark');
            $t->string('city')->default('Lucknow');
            $t->string('pincode', 6);
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            $t->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('is_default')->default(false);
            $t->softDeletes();
            $t->timestamps();
        });

        Schema::create('warehouses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('city_id')->constrained();
            $t->string('name');
            $t->string('address')->nullable();
            $t->timestamps();
        });

        Schema::create('stock_levels', function (Blueprint $t) {
            $t->id();
            $t->foreignId('warehouse_id')->constrained();
            $t->foreignId('variant_id')->constrained('product_variants')->cascadeOnDelete();
            $t->integer('on_hand')->default(0);
            $t->integer('reserved')->default(0);
            $t->integer('reorder_level')->default(10);
            // stocked: counted on the shelf. daily: bought fresh each morning against orders.
            $t->string('availability_mode', 20)->default('stocked');
            $t->boolean('available_today')->default(true);
            $t->timestamps();
            $t->unique(['warehouse_id', 'variant_id']);
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('warehouse_id')->constrained();
            $t->foreignId('variant_id')->constrained('product_variants');
            $t->integer('qty');
            $t->string('type', 30);
            $t->string('ref_type', 30)->nullable();
            $t->unsignedBigInteger('ref_id')->nullable();
            $t->string('note')->nullable();
            $t->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('slot_templates', function (Blueprint $t) {
            $t->id();
            $t->string('starts_at', 5); // "06:00", local time
            $t->string('ends_at', 5);
            $t->unsignedInteger('capacity')->default(12);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // One row per zone, date and slot. It is locked while an order is placed.
        Schema::create('slot_capacity', function (Blueprint $t) {
            $t->id();
            $t->foreignId('zone_id')->constrained()->cascadeOnDelete();
            $t->foreignId('slot_template_id')->constrained()->cascadeOnDelete();
            $t->string('date', 10);
            $t->unsignedInteger('capacity');
            $t->unsignedInteger('booked')->default(0);
            $t->boolean('is_paused')->default(false);
            $t->timestamps();
            $t->unique(['zone_id', 'slot_template_id', 'date']);
        });

        Schema::create('banners', function (Blueprint $t) {
            $t->id();
            $t->string('title_en');
            $t->string('title_hi');
            $t->string('body_en')->nullable();
            $t->string('body_hi')->nullable();
            $t->string('art', 40)->nullable();
            $t->string('target')->nullable(); // app route, e.g. /puja/satyanarayan-katha
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('festivals', function (Blueprint $t) {
            $t->id();
            $t->string('name_en');
            $t->string('name_hi');
            $t->date('date');
            $t->foreignId('puja_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['festivals', 'banners', 'slot_capacity', 'slot_templates', 'stock_movements', 'stock_levels', 'warehouses', 'addresses', 'zones', 'cities', 'kit_template_items', 'kit_templates', 'pandits', 'pujas', 'price_history', 'product_variants', 'products', 'categories'] as $x) {
            Schema::dropIfExists($x);
        }
    }
};
