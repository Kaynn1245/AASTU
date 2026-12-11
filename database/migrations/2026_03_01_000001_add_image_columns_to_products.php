<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->string('image', 500)->nullable()->after('description');
            $t->string('image2', 500)->nullable()->after('image');
            $t->string('image3', 500)->nullable()->after('image2');
            $t->string('image4', 500)->nullable()->after('image3');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->dropColumn(['image', 'image2', 'image3', 'image4']);
        });
    }
};