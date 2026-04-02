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
            $table->string('phone')->nullable()->after('password');
            $table->string('avatar')->nullable()->after('phone');
            $table->foreignId('outlet_id')->nullable()->after('avatar')->constrained('outlets')->onDelete('set null');
            $table->boolean('is_active')->default(true)->after('outlet_id');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['outlet_id']);
            $table->dropColumn([
                'phone',
                'avatar',
                'outlet_id',
                'is_active',
                'last_login_at'
            ]);
            $table->dropSoftDeletes();
        });
    }
};
