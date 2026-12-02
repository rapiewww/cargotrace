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
        Schema::table('users', function (Blueprint $table) {
            $table->string('trade_account_status', 30)->default('STANDARD')->after('is_active')->index();
            $table->string('tax_id', 80)->nullable()->after('company_name');
            $table->string('country_code', 2)->nullable()->after('tax_id');
            $table->string('business_type', 80)->nullable()->after('country_code');
            $table->timestamp('verified_at')->nullable()->after('trade_account_status');
            $table->foreignId('verified_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            $table->text('verification_notes')->nullable()->after('verified_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn([
                'trade_account_status',
                'tax_id',
                'country_code',
                'business_type',
                'verified_at',
                'verification_notes',
            ]);
        });
    }
};
