<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('lead_partners', function (Blueprint $table) {
            $table->string('title')->after('id')->unique()->nullable();
            $table->renameColumn('name', 'utm_source');
            $table->string('cpl')->after('scripts')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('lead_partners', function (Blueprint $table) {
            $table->dropColumn('title');
            $table->renameColumn('utm_source', 'name');
            $table->dropColumn('cpl');
        });
    }
};
