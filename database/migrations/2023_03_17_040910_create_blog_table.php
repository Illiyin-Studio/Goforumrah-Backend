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
        Schema::create('blog', function (Blueprint $table) {
            $table->increments('id_blog');
            $table->unsignedInteger('id_blog_category');
            $table->foreign('id_blog_category')->references('id_blog_category')->on('blog_category');
            $table->string('title');
            $table->string('title_icon')->nullable();
            $table->dateTime('datetime');
            $table->longText('content')->nullable();
            $table->smallInteger('featured')->default(0);

            $table->smallInteger('soft_delete')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('blog');
    }
};
