<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('phone', 30)->nullable()->after('email');
            $t->string('role', 20)->default('customer')->index()->after('password');
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->unsignedBigInteger('price');
            $t->unsignedInteger('stock_quantity')->default(0);
            $t->boolean('is_sold_out')->default(false)->index();
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_published')->default(true)->index();
            $t->string('size_chart_image')->nullable();
            $t->timestamps();
            $t->index(['category_id', 'is_published']);
        });

        Schema::create('product_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('image_path');
            $t->boolean('is_primary')->default(false);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('product_sizes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('size', 20);
            $t->decimal('width', 5, 1)->nullable();
            $t->decimal('length', 5, 1)->nullable();
            $t->decimal('sleeve', 5, 1)->nullable();
            $t->decimal('shoulder', 5, 1)->nullable();
            $t->timestamps();
            $t->unique(['product_id', 'size']);
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('order_number')->unique();
            $t->string('customer_name');
            $t->string('email');
            $t->string('phone', 30);
            $t->string('address');
            $t->string('city');
            $t->string('country')->default('Vietnam');
            $t->string('payment_method', 30)->default('cod');
            $t->unsignedBigInteger('subtotal');
            $t->unsignedBigInteger('total');
            $t->string('status', 20)->default('pending')->index();
            $t->timestamps();
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('product_name');
            $t->string('size', 20)->nullable();
            $t->unsignedInteger('quantity');
            $t->unsignedBigInteger('price');
            $t->unsignedBigInteger('subtotal');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['order_items', 'orders', 'product_sizes', 'product_images', 'products', 'categories'] as $t) Schema::dropIfExists($t);
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['phone', 'role']));
    }
};