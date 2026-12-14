<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transport_team_members', function (Blueprint $table) {
            $table->string('name')->nullable()->after('factory_membership_id');
            $table->string('phone', 20)->nullable()->after('name');
        });

        Schema::table('transport_team_members', function (Blueprint $table) {
            $table->foreignId('factory_membership_id')->nullable()->change();
        });

        DB::statement("
            UPDATE transport_team_members tm
            JOIN factory_memberships fm ON fm.id = tm.factory_membership_id
            JOIN users u ON u.id = fm.user_id
            SET tm.name = TRIM(CONCAT_WS(' ', u.first_name, u.middle_name, u.last_name)),
                tm.phone = u.phone
            WHERE tm.name IS NULL
        ");
    }

    public function down(): void
    {
        Schema::table('transport_team_members', function (Blueprint $table) {
            $table->dropColumn(['name', 'phone']);
        });
    }
};
