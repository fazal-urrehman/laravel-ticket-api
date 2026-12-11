<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email')->unique(); $t->string('password'); $t->rememberToken(); $t->timestamps();
        });
        Schema::create('personal_access_tokens', function (Blueprint $t) {
            $t->id(); $t->morphs('tokenable'); $t->text('name'); $t->string('token',64)->unique(); $t->text('abilities')->nullable();
            $t->timestamp('last_used_at')->nullable(); $t->timestamp('expires_at')->nullable()->index(); $t->timestamps();
        });
        Schema::create('tickets', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->string('subject',160); $t->text('description');
            $t->enum('priority',['low','normal','high'])->default('normal'); $t->enum('status',['open','in_progress','closed'])->default('open');
            $t->timestamps(); $t->index(['user_id','status','id']); $t->index(['user_id','priority','id']);
        });
    }
    public function down(): void { Schema::dropIfExists('tickets'); Schema::dropIfExists('personal_access_tokens'); Schema::dropIfExists('users'); }
};
