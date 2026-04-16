<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table) {
                $table->id();

                // Store and Category Relations
                $table->integer('store_id')->nullable();
                $table->unsignedBigInteger('category_id')->nullable();
                $table->unsignedBigInteger('subcategory_id')->nullable();
                $table->unsignedBigInteger('childcategory_id')->nullable();
                $table->integer('subsubcategory_id')->nullable();

                // Brand and Model Relations
                $table->unsignedBigInteger('brand_id')->nullable();
                $table->unsignedBigInteger('model_id')->nullable();
                $table->string('model', 200)->nullable();

                // Basic Product Information
                $table->string('name');
                $table->string('code')->nullable();
                $table->string('sku', 100)->nullable();
                $table->string('barcode', 100)->nullable();
                $table->string('hsn_code', 100)->nullable();

                // Images
                $table->string('image')->nullable();
                $table->string('multiple_images')->nullable();
                $table->text('photos')->nullable();
                $table->string('thumbnail_img')->nullable();
                $table->text('pdf_images')->nullable();
                $table->string('image_alt_tag')->nullable();
                $table->string('meta_img')->nullable();

                // Descriptions
                $table->longText('short_description')->nullable();
                $table->longText('description')->nullable();
                $table->longText('specification')->nullable();

                // Product Attributes (JSON)
                $table->longText('attributes')->nullable();
                $table->longText('shipping_info')->nullable();
                $table->longText('tax_info')->nullable();
                $table->longText('warrenty_policy')->nullable();
                $table->longText('size_chart')->nullable();

                // Pricing
                $table->double('price')->default(0);
                $table->float('discount')->nullable();
                $table->string('discount_type', 20)->nullable();
                $table->double('discount_price')->default(0);
                $table->integer('discount_parcent')->nullable();
                $table->decimal('dealer_price', 16, 2)->nullable();
                $table->decimal('cash_price', 16, 2)->nullable();
                $table->decimal('purchase_price', 16, 2)->nullable();
                $table->decimal('partial_payment_price', 16, 2)->nullable();

                // Stock Management
                $table->double('stock')->default(0);
                $table->integer('current_stock')->nullable();
                $table->integer('min_order_qty')->nullable();
                $table->integer('max_order_qty')->nullable();
                $table->integer('low_stock')->nullable();
                $table->integer('dealer_min_qty')->nullable();
                $table->string('stock_availability', 50)->nullable();
                $table->text('stock_notes')->nullable();

                // Unit and Measurement
                $table->unsignedBigInteger('unit_id')->nullable();
                $table->string('unit', 50)->nullable();
                $table->string('chest', 60)->nullable();
                $table->string('length', 60)->nullable();
                $table->string('sleeve', 60)->nullable();
                $table->string('waist', 60)->nullable();
                $table->string('weight', 60)->nullable();
                $table->string('size_ratio', 100)->nullable();

                // Fabrication
                $table->text('fabrication')->nullable();
                $table->string('fabrication_gsm_ounce', 100)->nullable();

                // Contact Information
                $table->string('contact_number', 40)->nullable();
                $table->text('contact_description')->nullable();
                $table->string('availability_status', 50)->nullable();

                // Tags and Media
                $table->string('tags')->nullable();
                $table->string('video_url')->nullable();
                $table->string('youtube_video_link')->nullable();
                $table->string('video_provider', 50)->nullable();

                // Warranty
                $table->tinyInteger('warrenty_id')->nullable();

                // Related Products (JSON)
                $table->longText('related_similar_products')->nullable();
                $table->longText('related_recommended_products')->nullable();
                $table->longText('related_addon_products')->nullable();

                // Notification
                $table->string('notification_title')->nullable();
                $table->text('notification_description')->nullable();
                $table->string('notification_button_text', 150)->nullable();
                $table->string('notification_button_url')->nullable();
                $table->string('notification_image_path')->nullable();
                $table->unsignedBigInteger('notification_image_id')->nullable();
                $table->tinyInteger('notification_is_show')->default(0);

                // SEO and Meta
                $table->string('slug')->nullable();
                $table->string('meta_title')->nullable();
                $table->longText('meta_keywords')->nullable();
                $table->longText('meta_description')->nullable();
                $table->string('meta_image')->nullable();

                // Flags and Status
                $table->tinyInteger('flag_id')->nullable();
                $table->tinyInteger('status')->default(1);
                $table->tinyInteger('special_offer')->default(0);
                $table->tinyInteger('has_variant')->default(0);
                $table->tinyInteger('is_package')->default(0);
                $table->tinyInteger('is_demo')->default(0);
                $table->tinyInteger('is_product_qty_multiply')->default(0);
                $table->tinyInteger('digital')->default(0);
                $table->tinyInteger('todays_deal')->default(0);
                $table->tinyInteger('published')->default(1);
                $table->tinyInteger('featured')->default(0);

                // Offer
                $table->string('offer_end_time')->nullable();

                // Rewards
                $table->double('reward_points')->default(0);

                // Additional Fields
                $table->string('added_by')->nullable();
                $table->integer('user_id')->nullable();
                $table->integer('publisher_id')->nullable();
                $table->string('product_type', 50)->nullable();
                $table->string('payment_type', 50)->nullable();
                $table->string('partial_payment_type', 50)->nullable();
                $table->string('tax_type', 50)->nullable();
                $table->string('pick_up', 50)->nullable();
                $table->decimal('shipping_cost_inside_dhaka', 16, 2)->nullable();
                $table->decimal('shipping_cost_outside_dhaka', 16, 2)->nullable();
                $table->integer('num_of_sale')->default(0);
                $table->decimal('rating', 3, 2)->nullable();

                // Files
                $table->string('pdf')->nullable();
                $table->string('file_name')->nullable();
                $table->string('file_path')->nullable();

                // Creator and Updater
                $table->unsignedBigInteger('creator')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();

                $table->timestamps();

                // Indexes
                $table->index('category_id');
                $table->index('brand_id');
                $table->index('flag_id');
                $table->index('status');
                $table->index('slug');
                $table->index('featured');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
