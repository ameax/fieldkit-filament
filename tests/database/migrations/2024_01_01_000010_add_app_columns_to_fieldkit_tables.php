<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Columns the fieldkit-core models and these resources use, but which the
 * fieldkit-core migrations do not create yet (host apps add them themselves).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fieldkit_forms', function (Blueprint $table) {
            $table->unsignedTinyInteger('priority')->default(10)->index();
        });

        Schema::table('fieldkit_definitions', function (Blueprint $table) {
            $table->string('validation_pattern')->nullable();
        });
    }
};
