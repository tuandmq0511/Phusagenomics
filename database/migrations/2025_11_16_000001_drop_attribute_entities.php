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
        $pivotTables = [
            'product_variant_attribute',
            'attribute_catalogue_attribute',
        ];

        foreach ($pivotTables as $table) {
            if (Schema::hasTable($table)) {
                Schema::drop($table);
            }
        }

        $languageTables = [
            'attribute_language',
            'attribute_catalogue_language',
        ];

        foreach ($languageTables as $table) {
            if (Schema::hasTable($table)) {
                Schema::drop($table);
            }
        }

        Schema::dropIfExists('attributes');
        Schema::dropIfExists('attribute_catalogues');

        if (Schema::hasTable('product_catalogues') && Schema::hasColumn('product_catalogues', 'attribute')) {
            Schema::table('product_catalogues', function (Blueprint $table) {
                $table->dropColumn('attribute');
            });
        }

        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                foreach (['attributeCatalogue', 'attribute', 'variant'] as $column) {
                    if (Schema::hasColumn('products', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                if (!Schema::hasColumn('products', 'attributeCatalogue')) {
                    $table->text('attributeCatalogue')->nullable();
                }
                if (!Schema::hasColumn('products', 'attribute')) {
                    $table->text('attribute')->nullable();
                }
                if (!Schema::hasColumn('products', 'variant')) {
                    $table->text('variant')->nullable();
                }
            });
        }

        if (Schema::hasTable('product_catalogues') && !Schema::hasColumn('product_catalogues', 'attribute')) {
            Schema::table('product_catalogues', function (Blueprint $table) {
                $table->json('attribute')->nullable();
            });
        }

        if (!Schema::hasTable('attribute_catalogues')) {
            Schema::create('attribute_catalogues', function (Blueprint $table) {
                $table->id();
                $table->integer('parent_id')->default(0);
                $table->integer('lft')->default(0);
                $table->integer('rgt')->default(0);
                $table->integer('level')->default(0);
                $table->string('image')->nullable();
                $table->string('icon')->nullable();
                $table->text('album')->nullable();
                $table->tinyInteger('publish')->default(1);
                $table->tinyInteger('follow')->default(0);
                $table->integer('order')->default(0);
                $table->unsignedBigInteger('user_id');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                $table->timestamp('deleted_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('attributes')) {
            Schema::create('attributes', function (Blueprint $table) {
                $table->id();
                $table->integer('attribute_catalogue_id')->default(0);
                $table->string('image')->nullable();
                $table->string('icon')->nullable();
                $table->text('album')->nullable();
                $table->tinyInteger('publish')->default(1);
                $table->tinyInteger('follow')->default(1);
                $table->integer('order')->default(0);
                $table->unsignedBigInteger('user_id');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                $table->timestamp('deleted_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('attribute_catalogue_language')) {
            Schema::create('attribute_catalogue_language', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('attribute_catalogue_id');
                $table->unsignedBigInteger('language_id');
                $table->string('name')->nullable();
                $table->string('canonical')->nullable();
                $table->string('meta_title')->nullable();
                $table->string('meta_keyword')->nullable();
                $table->string('meta_description')->nullable();
                $table->text('description')->nullable();
                $table->longText('content')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('attribute_language')) {
            Schema::create('attribute_language', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('attribute_id');
                $table->unsignedBigInteger('language_id');
                $table->string('name')->nullable();
                $table->string('canonical')->nullable();
                $table->string('meta_title')->nullable();
                $table->string('meta_keyword')->nullable();
                $table->string('meta_description')->nullable();
                $table->text('description')->nullable();
                $table->longText('content')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('attribute_catalogue_attribute')) {
            Schema::create('attribute_catalogue_attribute', function (Blueprint $table) {
                $table->unsignedBigInteger('attribute_catalogue_id');
                $table->unsignedBigInteger('attribute_id');
                $table->foreign('attribute_catalogue_id')->references('id')->on('attribute_catalogues')->onDelete('cascade');
                $table->foreign('attribute_id')->references('id')->on('attributes')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('product_variant_attribute')) {
            Schema::create('product_variant_attribute', function (Blueprint $table) {
                $table->unsignedBigInteger('product_variant_id');
                $table->unsignedBigInteger('attribute_id');
                $table->foreign('product_variant_id')->references('id')->on('product_variants')->onDelete('cascade');
                $table->foreign('attribute_id')->references('id')->on('attributes')->onDelete('cascade');
                $table->timestamps();
            });
        }
    }
};



