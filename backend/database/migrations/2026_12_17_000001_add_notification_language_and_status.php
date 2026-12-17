<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', fn(Blueprint $table) => $table->string('preferred_language', 2)->default('en'));
        Schema::table('email_notifications', fn(Blueprint $table) => $table->string('order_status')->nullable());
    }

    public function down(): void
    {
        Schema::table('email_notifications', fn(Blueprint $table) => $table->dropColumn('order_status'));
        Schema::table('users', fn(Blueprint $table) => $table->dropColumn('preferred_language'));
    }
};
