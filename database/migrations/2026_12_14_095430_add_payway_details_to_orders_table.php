<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('orders')) {
            Schema::create('orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('order_number', 40)->unique();
                $table->string('customer_name', 100);
                $table->string('email', 150);
                $table->string('phone', 20);
                $table->string('address', 255);
                $table->string('city', 100);
                $table->string('country', 100);
                $table->string('payment_method', 30);
                $table->string('payment_ref', 64)->nullable();
                $table->decimal('subtotal', 12, 2)->default(0);
                $table->decimal('shipping_fee', 12, 2)->default(0);
                $table->decimal('total', 12, 2)->default(0);
                $table->string('status', 30)->default('pending');
                $table->timestamp('paid_at')->nullable();
                $table->string('payer_name', 120)->nullable();
                $table->string('payer_account', 64)->nullable();
                $table->string('payer_bank', 100)->nullable();
                $table->string('payway_trx_id', 100)->nullable();
                $table->string('payway_apv', 32)->nullable();
                $table->string('payment_type', 40)->nullable();
                $table->decimal('paid_amount', 12, 2)->nullable();
                $table->string('paid_currency', 10)->nullable();
                $table->timestamps();
            });

            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'payment_ref')) {
                $table->string('payment_ref', 64)->nullable()->after('payment_method');
            }
            if (!Schema::hasColumn('orders', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('orders', 'payer_name')) {
                $table->string('payer_name', 120)->nullable();
            }
            if (!Schema::hasColumn('orders', 'payer_account')) {
                $table->string('payer_account', 64)->nullable();
            }
            if (!Schema::hasColumn('orders', 'payer_bank')) {
                $table->string('payer_bank', 100)->nullable();
            }
            if (!Schema::hasColumn('orders', 'payway_trx_id')) {
                $table->string('payway_trx_id', 100)->nullable();
            }
            if (!Schema::hasColumn('orders', 'payway_apv')) {
                $table->string('payway_apv', 32)->nullable();
            }
            if (!Schema::hasColumn('orders', 'payment_type')) {
                $table->string('payment_type', 40)->nullable();
            }
            if (!Schema::hasColumn('orders', 'paid_amount')) {
                $table->decimal('paid_amount', 12, 2)->nullable();
            }
            if (!Schema::hasColumn('orders', 'paid_currency')) {
                $table->string('paid_currency', 10)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};