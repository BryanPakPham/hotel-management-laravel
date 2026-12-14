<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->enum('discount_type', ['percent', 'fixed']);
            $table->decimal('discount_value', 12, 2);
            $table->decimal('min_amount', 12, 2)->default(0);
            $table->date('starts_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('coupon_id')
                ->nullable()
                ->constrained('coupons')
                ->restrictOnDelete();

            $table->string('coupon_code', 40)->nullable();
            $table->decimal('discount_amount', 12, 2)->default(0);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('coupon_id')
                ->nullable()
                ->constrained('coupons')
                ->restrictOnDelete();

            $table->string('coupon_code', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coupon_id');
            $table->dropColumn('coupon_code');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coupon_id');
            $table->dropColumn([
                'coupon_code',
                'discount_amount'
            ]);
        });

        Schema::dropIfExists('coupons');
    }
};