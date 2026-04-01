<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accumulated_fund_promotion_language', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('accumulated_fund_promotion_id');
            $table->unsignedBigInteger('language_id');
            $table->string('url')->nullable();
            $table->string('name');
            $table->string('canonical')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_keyword')->nullable();
            $table->string('meta_description')->nullable();
            $table->text('description')->nullable();
            $table->longText('content')->nullable();
            $table->timestamps();

            $table->unique(['accumulated_fund_promotion_id', 'language_id'], 'afp_lang_unique');
            $table->foreign('accumulated_fund_promotion_id', 'afp_lang_promo_fk')
                ->references('id')->on('accumulated_fund_promotions')->onDelete('cascade');
            $table->foreign('language_id', 'afp_lang_language_fk')
                ->references('id')->on('languages')->onDelete('cascade');
        });

        $now = now();
        DB::table('accumulated_fund_promotion_language')->insertUsing(
            [
                'accumulated_fund_promotion_id',
                'language_id',
                'url',
                'name',
                'canonical',
                'meta_title',
                'meta_keyword',
                'meta_description',
                'description',
                'content',
                'created_at',
                'updated_at',
            ],
            DB::table('accumulated_fund_promotions')->select([
                'id',
                DB::raw('1'),
                DB::raw('NULL'),
                'name',
                DB::raw('NULL'),
                DB::raw('NULL'),
                DB::raw('NULL'),
                DB::raw('NULL'),
                'description',
                DB::raw('NULL'),
                DB::raw("'" . $now . "'"),
                DB::raw("'" . $now . "'"),
            ])
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('accumulated_fund_promotion_language');
    }
};
