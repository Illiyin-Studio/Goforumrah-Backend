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
        Schema::create('email', function (Blueprint $table) {
            $table->increments('id_email');
            $table->string('firstname')->nullable();
            $table->string('lastname')->nullable();
            $table->string('email_address');
            $table->string('subject');
            $table->text('email_body');
            $table->smallInteger('status'); // 1 = unread, 2 = readed, 3 = draft, 4 = sent
            $table->smallInteger('email_type'); // 1 = from customer, 2 to customer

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
        Schema::dropIfExists('email');
    }
};
