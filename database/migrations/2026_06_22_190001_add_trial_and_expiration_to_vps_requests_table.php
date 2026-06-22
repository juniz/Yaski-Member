<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('vps_requests', function (Blueprint $table) {
            $table->dateTime('trial_ends_at')->nullable()->after('ip_tunnel');
            $table->dateTime('expired_at')->nullable()->after('trial_ends_at');
            $table->string('payment_order_id')->nullable()->unique()->after('order_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('vps_requests', function (Blueprint $table) {
            $table->dropColumn(['trial_ends_at', 'expired_at', 'payment_order_id']);
        });
    }
};
