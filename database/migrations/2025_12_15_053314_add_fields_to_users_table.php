<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Add timezone and region fields
            $table->string('timezone')->default('UTC')->after('password');
            $table->string('country', 2)->nullable()->after('timezone');
            $table->string('city')->nullable()->after('country');
            $table->string('region')->nullable()->after('city');
            $table->string('ip_address')->nullable()->after('region');
            
            // Add profile fields
            $table->string('phone')->nullable()->after('ip_address');
            $table->text('bio')->nullable()->after('phone');
            $table->string('avatar')->nullable()->after('bio');
            
            // Add preferences
            $table->json('preferences')->nullable()->after('avatar');
            
            // Add status fields
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active')->after('preferences');
            $table->timestamp('last_login_at')->nullable()->after('status');
            $table->string('last_login_ip')->nullable()->after('last_login_at');
            
            // Add soft deletes
            $table->softDeletes()->after('updated_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'timezone',
                'country',
                'city',
                'region',
                'ip_address',
                'phone',
                'bio',
                'avatar',
                'preferences',
                'status',
                'last_login_at',
                'last_login_ip',
            ]);
            $table->dropSoftDeletes();
        });
    }
};