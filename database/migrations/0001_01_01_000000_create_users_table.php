<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUsersTable extends Migration
{
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique()->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->string('role')->default('user'); // user, specialist, admin
            $table->date('age')->nullable();
            $table->string('gender')->nullable();
            $table->string('phone')->nullable();
            $table->boolean('has_disease')->default(false);
            $table->string('specialist_code')->nullable();
            $table->text('bio')->nullable();
            $table->string('image')->nullable();
            $table->decimal('wallet')->default(0);
            $table->integer('points')->default(0);
            $table->string('fcm_token')->nullable();

        });
    }


    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('fcm_token');
        });
    }

}
